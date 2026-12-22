<?php
namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\Process\Process;

class AdminController extends Controller
{
    private const ALIASES = [
        'envelope_no' => ['envelope', 'envelope no', 'envelope number', 'env no', 'id', 'id no', 'serial', 'sl', 'sl no', 'card no', 'number', 'no'],
        'name' => ['name', 'guest name', 'guest', 'full name', 'dealer name'],
        'category' => ['category', 'type', 'guest type', 'class', 'group'],
        'company' => ['company', 'organization', 'organisation', 'shop', 'firm', 'business', 'dealer', 'designation'],
        'zone' => ['zone', 'region', 'division'],
        'area' => ['area', 'district', 'address', 'location', 'territory', 'upazila', 'city'],
        'phone' => ['phone', 'mobile', 'mobile no', 'phone no', 'contact', 'cell'],
        'note' => ['remarks', 'remark', 'note', 'notes'],
    ];

    private function log(Request $r, string $action, ?int $gid, string $detail = ''): void
    {
        DB::table('activity_logs')->insert([
            'at' => DeskController::ts(), 'user' => $r->user()->username,
            'action' => $action, 'guest_id' => $gid, 'detail' => mb_substr($detail, 0, 250),
        ]);
    }

    // ------------------------------------------------------------ dashboard
    public function index()
    {
        return view('admin', ['users' => User::orderBy('role')->orderBy('username')->get()]);
    }

    // ------------------------------------------------------------ excel import
    private function headerMap(array $headers): array
    {
        $hs = array_map(fn ($h) => preg_replace('/\s+/', ' ', strtolower(trim((string) $h))), $headers);
        $map = [];
        foreach (self::ALIASES as $field => $names) {
            foreach ($names as $n) {
                $i = array_search($n, $hs, true);
                if ($i !== false && !in_array($i, $map, true)) {
                    $map[$field] = $i;
                    break;
                }
            }
        }
        return $map;
    }

    public function upload(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv,txt|max:20480']);
        try {
            $sheet = IOFactory::load($r->file('file')->getRealPath())->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->with('msg', 'Could not read file: ' . $e->getMessage());
        }
        if (!$rows) return back()->with('msg', 'File is empty');

        $map = $this->headerMap($rows[0]);
        if (!isset($map['name'])) {
            return back()->with('msg', "No 'Name' column found in first row. Columns seen: " . implode(', ', array_map('strval', $rows[0])));
        }

        if ($r->input('mode') === 'replace') Guest::query()->delete();
        $envSeen = array_flip(Guest::whereNotNull('envelope_no')->pluck('envelope_no')->map(fn ($e) => strtolower($e))->all());
        $npSeen = [];
        foreach (Guest::whereNotNull('phone_norm')->get(['name', 'phone_norm']) as $x) {
            $npSeen[strtolower($x->name) . '|' . $x->phone_norm] = 1;
        }

        $added = $dupEnv = $dupNp = 0;
        $examples = [];
        foreach (array_slice($rows, 1) as $i => $row) {
            $g = [];
            foreach ($map as $k => $ci) $g[$k] = trim((string) ($row[$ci] ?? ''));
            $name = mb_substr($g['name'] ?? '', 0, 255);
            if ($name === '') continue;
            $env = DeskController::cleanEnv($g['envelope_no'] ?? '');
            $phone = ($g['phone'] ?? '') !== '' ? $g['phone'] : null;
            $pn = $phone ? (DeskController::digits($phone) ?: null) : null;
            $rowNo = $i + 2;

            if ($env && isset($envSeen[strtolower($env)])) {
                $dupEnv++; $examples[] = "row {$rowNo}: envelope {$env}"; continue;
            }
            $key = strtolower($name) . '|' . $pn;
            if ($pn && isset($npSeen[$key])) {
                $dupNp++; $examples[] = "row {$rowNo}: {$name} / {$phone}"; continue;
            }
            try {
                Guest::insert([
                    'envelope_no' => $env, 'name' => $name,
                    'category' => ($g['category'] ?? '') ?: 'Other',
                    'company' => ($g['company'] ?? '') ?: null, 'zone' => ($g['zone'] ?? '') ?: null,
                    'area' => ($g['area'] ?? '') ?: null, 'phone' => $phone, 'phone_norm' => $pn,
                    'note' => ($g['note'] ?? '') ?: null,
                ]);
            } catch (QueryException $e) {
                $dupNp++; $examples[] = "row {$rowNo}: {$name} (duplicate)"; continue;
            }
            if ($env) $envSeen[strtolower($env)] = 1;
            if ($pn) $npSeen[$key] = 1;
            $added++;
        }
        $this->log($r, 'upload', null, "+{$added}, dup envelope {$dupEnv}, dup name+mobile {$dupNp}");
        $m = "Imported {$added} guests. Skipped: {$dupEnv} duplicate envelope no, {$dupNp} duplicate name+mobile.";
        if ($examples) $m .= ' e.g. ' . implode('; ', array_slice($examples, 0, 10));
        return back()->with('msg', $m);
    }

    // ------------------------------------------------------------ users
    public function user(Request $r)
    {
        $d = $r->validate([
            'uid' => 'required|integer|exists:users,id',
            'username' => 'required|string|max:50',
            'password' => 'nullable|string|min:4',
        ]);
        $u = User::findOrFail($d['uid']);
        $un = strtolower(trim($d['username']));
        if ($un !== $u->username && in_array($u->username, ['admin', DeskController::WALKIN_USER], true)) {
            return back()->with('msg', "'{$u->username}' cannot be renamed (admin / walk-in access depends on it). You can change its password.");
        }
        if (User::where('username', $un)->where('id', '<>', $u->id)->exists()) {
            return back()->with('msg', "Username '{$un}' is already used");
        }
        $u->username = $un;
        if (!empty($d['password'])) $u->password = $d['password'];   // 'hashed' cast
        $u->save();
        return back()->with('msg', 'User updated: ' . $u->username);
    }

    // ------------------------------------------------------------ guests (admin edit)
    public function guests(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $query = Guest::query();
        foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $like = '%' . $term . '%';
            $d = DeskController::digits($term);
            $query->where(function ($w) use ($like, $d) {
                foreach (['name', 'zone', 'area', 'company', 'envelope_no', 'token_no', 'phone', 'category', 'note'] as $c) $w->orWhere($c, 'like', $like);
                if (strlen($d) >= 3) $w->orWhere('phone_norm', 'like', '%' . $d . '%');
            });
        }
        if ($r->query('noenv')) $query->whereNull('envelope_no')->where('category', '<>', DeskController::NOT_ASSIGN);
        if ($r->query('unassigned')) $query->where('category', DeskController::NOT_ASSIGN);
        $p = $query->orderByRaw('(envelope_no + 0)')->orderBy('name')->simplePaginate(50)->withQueryString();
        return view('admin_guests', ['guests' => $p, 'q' => $q, 'noenv' => $r->query('noenv'), 'unassigned' => $r->query('unassigned')]);
    }

    public function guestForm($id = null)
    {
        $g = $id ? Guest::findOrFail($id) : new Guest(['category' => 'Dealer']);
        return view('admin_guest_form', ['g' => $g]);
    }

    public function guestSave(Request $r, $id = null)
    {
        $d = $r->validate([
            'envelope_no' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:30',
            'company' => 'nullable|string|max:255',
            'zone' => 'nullable|string|max:100',
            'area' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:1000',
        ]);
        $g = $id ? Guest::findOrFail($id) : new Guest();
        $env = DeskController::cleanEnv($d['envelope_no'] ?? '');
        $name = trim($d['name']);
        $phone = trim($d['phone'] ?? '') ?: null;
        $pn = $phone ? (DeskController::digits($phone) ?: null) : null;

        $exEnv = $env ? Guest::where('envelope_no', $env)->when($id, fn ($q) => $q->where('id', '<>', $id))->first() : null;
        if ($exEnv && DeskController::isNA($exEnv) && !$exEnv->registered) {   // free envelope row: take it over
            $exEnv->delete();
            $exEnv = null;
        }
        $exNp = $pn ? Guest::where('name', $name)->where('phone_norm', $pn)->when($id, fn ($q) => $q->where('id', '<>', $id))->first() : null;
        if ($exEnv) return back()->withInput()->with('msg', "Envelope no {$env} already belongs to: {$exEnv->name}");
        if ($exNp) return back()->withInput()->with('msg', "Same name + mobile already exists (envelope " . ($exNp->envelope_no ?: '—') . ')');

        $g->fill([
            'envelope_no' => $env, 'name' => $name, 'category' => trim($d['category']),
            'company' => trim($d['company'] ?? '') ?: null, 'zone' => trim($d['zone'] ?? '') ?: null,
            'area' => trim($d['area'] ?? '') ?: null, 'phone' => $phone, 'phone_norm' => $pn,
            'note' => trim($d['note'] ?? '') ?: null,
        ]);
        try {
            $g->save();
        } catch (QueryException $e) {
            return back()->withInput()->with('msg', 'Duplicate envelope no or name + mobile.');
        }
        $this->log($r, $id ? 'edit' : 'create', $g->id, $g->name);
        return redirect('/admin/guests?q=' . urlencode($env ?: $name))->with('msg', 'Saved: ' . $g->name);
    }

    // ------------------------------------------------------------ report
    private function reportQuery(Request $r)
    {
        $q = DB::table('guests as g')->leftJoin('guests as r', 'r.id', '=', 'g.reference_id');
        if ($r->query('status') === 'unassigned') $q->where('g.category', DeskController::NOT_ASSIGN);
        else $q->where('g.category', '<>', DeskController::NOT_ASSIGN);
        if ($c = $r->query('category')) $q->where('g.category', $c);
        if ($z = $r->query('zone')) $q->where('g.zone', $z);
        switch ($r->query('status')) {
            case 'registered': $q->where('g.registered', 1); break;
            case 'pending':    $q->where('g.registered', 0); break;
            case 'walkin':     $q->where('g.walk_in', 1); break;
            case 'noenv':      $q->whereNull('g.envelope_no'); break;
            case 'nogift':     $q->where('g.registered', 1)->where('g.gift_given', 0); break;
            case 'nolunch':    $q->where('g.registered', 1)->where('g.lunch_given', 0); break;
        }
        if ($s = trim((string) $r->query('q', ''))) {
            $like = '%' . $s . '%';
            $q->where(fn ($w) => $w->where('g.name', 'like', $like)->orWhere('g.envelope_no', 'like', $like)
                ->orWhere('g.phone', 'like', $like)->orWhere('g.company', 'like', $like)->orWhere('g.area', 'like', $like));
        }
        return $q->select('g.*', 'r.envelope_no as ref_env', 'r.name as ref_name');
    }

    public function report(Request $r)
    {
        $t = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->selectRaw('COUNT(*) total, SUM(registered) reg, SUM(gift_given) gift, SUM(lunch_given) lunch, SUM(walk_in) walk, SUM(envelope_no IS NULL) noenv')->first();
        $agg = 'COUNT(*) total, SUM(registered) reg, SUM(gift_given) gift, SUM(lunch_given) lunch';
        $byCat = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->selectRaw("category as k, $agg")->groupBy('category')->orderByDesc('total')->get();
        $byZone = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->selectRaw("COALESCE(NULLIF(zone,''),'(none)') as k, $agg")->groupBy('k')->orderByDesc('total')->get();
        $regBy = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->where('registered', 1)->selectRaw('registered_by b, COUNT(*) n')->groupBy('b')->pluck('n', 'b');
        $giftBy = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->where('gift_given', 1)->selectRaw('gift_by b, COUNT(*) n')->groupBy('b')->pluck('n', 'b');
        $lunchBy = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->where('lunch_given', 1)->selectRaw('lunch_by b, COUNT(*) n')->groupBy('b')->pluck('n', 'b');
        $booths = collect($regBy->keys())->merge($giftBy->keys())->merge($lunchBy->keys())->unique()->sort()->values();
        $byHour = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->where('registered', 1)->selectRaw('SUBSTR(registered_at,12,2) as hr, COUNT(*) n')->groupBy('hr')->orderBy('hr')->get();
        $cats = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->distinct()->orderBy('category')->pluck('category');
        $zones = DB::table('guests')->where('category', '<>', DeskController::NOT_ASSIGN)->whereNotNull('zone')->where('zone', '<>', '')->distinct()->orderBy('zone')->pluck('zone');
        $free = DB::table('guests')->where('category', DeskController::NOT_ASSIGN)->count();
        $list = $this->reportQuery($r)->orderBy('g.name')->simplePaginate(100)->withQueryString();
        return view('admin_report', compact('free', 't', 'byCat', 'byZone', 'booths', 'regBy', 'giftBy', 'lunchBy', 'byHour', 'cats', 'zones', 'list'));
    }

    public function exportCsv(Request $r)
    {
        $cols = ['envelope_no', 'name', 'category', 'company', 'zone', 'area', 'phone', 'note', 'registered', 'registered_at',
            'registered_by', 'gift_given', 'gift_at', 'gift_by', 'lunch_given', 'lunch_at', 'lunch_by', 'walk_in', 'token_no', 'ref_env', 'ref_name'];
        $header = ['envelope_no', 'name', 'category', 'company', 'zone', 'area', 'phone', 'remarks', 'registered', 'registered_at',
            'registered_by', 'gift_given', 'gift_at', 'gift_by', 'lunch_given', 'lunch_at', 'lunch_by', 'walk_in', 'token_no', 'reference_envelope', 'reference_name'];
        $q = $this->reportQuery($r)->orderBy('g.name')->orderBy('g.id');
        return response()->streamDownload(function () use ($cols, $header, $q) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            $q->chunk(500, function ($chunk) use ($out, $cols) {
                foreach ($chunk as $g) {
                    fputcsv($out, array_map(fn ($c) => $g->$c, $cols));
                }
            });
            fclose($out);
        }, 'guests_report_' . date('Ymd_His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------ backup (mysqldump)
    public function backup()
    {
        $c = config('database.connections.' . config('database.default'));
        $p = new Process(
            ['mysqldump', '--single-transaction', '--routines', '-h', (string) $c['host'], '-P', (string) $c['port'], '-u', $c['username'], $c['database']],
            null, ['MYSQL_PWD' => (string) $c['password']]
        );
        $p->setTimeout(120);
        $p->run();
        if (!$p->isSuccessful()) {
            return back()->with('msg', 'Backup failed: ' . trim($p->getErrorOutput()));
        }
        return response($p->getOutput(), 200, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => 'attachment; filename="primitek_backup_' . date('Ymd_His') . '.sql"',
        ]);
    }
}
