<?php
namespace App\Http\Controllers;

use App\Models\Guest;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeskController extends Controller
{
    /** Only admin and this booth login may add walk-in guests. */
    public const WALKIN_USER = 'booth7';

    public static function ts(): string
    {
        return now('Asia/Dhaka')->format('Y-m-d H:i:s');
    }

    /** Canonical phone digits: +8801711000001 / 8801711000001 / 1711000001 -> 01711000001 */
    public static function digits(?string $s): string
    {
        $d = preg_replace('/\D/', '', (string) $s);
        if (strlen($d) === 13 && str_starts_with($d, '880')) $d = '0' . substr($d, 3);
        elseif (strlen($d) === 10 && $d[0] === '1') $d = '0' . $d;
        return $d;
    }

    public static function cleanEnv(?string $s): ?string
    {
        $e = preg_replace('/\s+/', '', trim((string) $s));
        return $e === '' ? null : $e;
    }

    public static function canWalkin($u): bool
    {
        return $u && ($u->role === 'admin' || $u->username === self::WALKIN_USER);
    }

    private function who(Request $r): string
    {
        $u = $r->user();
        return $u->role === 'admin' ? 'Admin' : $u->booth;
    }

    private function log(Request $r, string $action, ?int $gid, string $detail = ''): void
    {
        DB::table('activity_logs')->insert([
            'at' => self::ts(), 'user' => $r->user()->username,
            'action' => $action, 'guest_id' => $gid, 'detail' => $detail,
        ]);
    }

    /** Guests -> arrays for JSON, with reference (main guest) name/envelope attached. */
    private function present($guests)
    {
        $guests = collect($guests);
        $ids = $guests->pluck('reference_id')->filter()->unique()->all();
        $refs = $ids ? Guest::whereIn('id', $ids)->get(['id', 'name', 'envelope_no'])->keyBy('id') : collect();
        return $guests->map(function ($g) use ($refs) {
            $a = $g->makeHidden('phone_norm')->toArray();
            $ref = $refs->get($g->reference_id);
            $a['ref_name'] = $ref ? $ref->name : null;
            $a['ref_env'] = $ref ? $ref->envelope_no : null;
            return $a;
        })->values();
    }

    private function err(string $m, int $code = 422)
    {
        return response()->json(['error' => $m], $code);
    }

    public function index()
    {
        return view('desk', ['canWalkin' => self::canWalkin(auth()->user())]);
    }

    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $query = Guest::query();
        foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $like = '%' . $term . '%';
            $d = self::digits($term);
            $query->where(function ($w) use ($like, $d) {
                foreach (['name', 'zone', 'area', 'company', 'envelope_no', 'phone', 'category', 'note'] as $c) {
                    $w->orWhere($c, 'like', $like);
                }
                if (strlen($d) >= 3) {
                    $w->orWhere('phone_norm', 'like', '%' . $d . '%');
                }
            });
        }
        $f = $r->query('filter');
        if ($f === 'pending') $query->where('registered', 0);
        if ($f === 'registered') $query->where('registered', 1);

        $rows = $query->orderByRaw('(envelope_no = ?) DESC', [$q])
            ->orderBy('registered')
            ->orderBy('name')
            ->limit(40)->get();
        return response()->json($this->present($rows));
    }

    /** Booth fills a MISSING envelope no (only when empty). Changing an existing one = admin only. */
    public function setEnvelope(Request $r, int $id)
    {
        $env = self::cleanEnv($r->input('envelope_no'));
        if (!$env || strlen($env) > 50) return $this->err('Enter a valid envelope no');
        $g = Guest::findOrFail($id);
        if ($g->envelope_no !== null) return $this->err('Envelope already set. Only admin can change it.');
        $owner = Guest::where('envelope_no', $env)->first();
        if ($owner) return $this->err("Envelope {$env} already belongs to: {$owner->name}");
        try {
            Guest::where('id', $id)->whereNull('envelope_no')->update(['envelope_no' => $env]);
        } catch (QueryException $e) {
            return $this->err("Envelope {$env} is already used");
        }
        $this->log($r, 'envelope', $id, $env);
        return response()->json(['ok' => true, 'guest' => $this->present(collect([Guest::find($id)]))->first()]);
    }

    public function action(Request $r, int $id, string $action)
    {
        $u = $r->user();
        $who = $this->who($r);
        $t = self::ts();
        $g = Guest::findOrFail($id);
        $base = fn () => Guest::where('id', $id);

        if (in_array($action, ['unregister', 'ungift', 'unlunch']) && $u->role !== 'admin') {
            return $this->err('Admin only', 403);
        }

        // Single conditional UPDATE = atomic; two booths can never both "win".
        switch ($action) {
            case 'register':
                $n = $base()->where('registered', 0)
                    ->update(['registered' => 1, 'registered_at' => $t, 'registered_by' => $who]);
                break;
            case 'gift':
                $n = $base()->where('gift_given', 0)->where('registered', 1)
                    ->update(['gift_given' => 1, 'gift_at' => $t, 'gift_by' => $who]);
                break;
            case 'lunch':
                $n = $base()->where('lunch_given', 0)->where('registered', 1)
                    ->update(['lunch_given' => 1, 'lunch_at' => $t, 'lunch_by' => $who]);
                break;
            case 'unregister':
                $n = $base()->update([
                    'registered' => 0, 'registered_at' => null, 'registered_by' => null,
                    'gift_given' => 0, 'gift_at' => null, 'gift_by' => null,
                    'lunch_given' => 0, 'lunch_at' => null, 'lunch_by' => null]);
                break;
            case 'ungift':
                $n = $base()->update(['gift_given' => 0, 'gift_at' => null, 'gift_by' => null]);
                break;
            case 'unlunch':
                $n = $base()->update(['lunch_given' => 0, 'lunch_at' => null, 'lunch_by' => null]);
                break;
            default:
                abort(404);
        }
        if ($n === 1) $this->log($r, $action, $id);
        return response()->json([
            'ok' => $n === 1,
            'guest' => $this->present(collect([Guest::find($id)]))->first(),
        ]);
    }

    /** Walk-in: preview the next "Name Guest-N" for the chosen reference (main) guest. */
    public function walkinNext(Request $r, int $id)
    {
        abort_unless(self::canWalkin($r->user()), 403, 'Walk-in is not allowed for this user');
        $g = Guest::findOrFail($id);
        if ($g->walk_in) return $this->err('Select the main guest, not a walk-in guest');
        $seq = (int) Guest::where('reference_id', $g->id)->max('guest_seq') + 1;
        return response()->json(['ok' => true, 'next_name' => $g->name . ' Guest-' . $seq]);
    }

    /** Walk-in: create + register. Admin and booth7 only. Reference guest picked via search. */
    public function walkin(Request $r)
    {
        abort_unless(self::canWalkin($r->user()), 403, 'Walk-in is not allowed for this user');
        $who = $this->who($r);
        $refId = (int) $r->input('reference_id') ?: null;
        $name = trim((string) $r->input('name'));
        $rem = trim((string) $r->input('remarks'));
        $t = self::ts();

        try {
            $g = DB::transaction(function () use ($refId, $name, $rem, $who, $t) {
                $common = ['walk_in' => 1, 'registered' => 1, 'registered_at' => $t, 'registered_by' => $who, 'category' => 'Guest'];
                if ($refId) {
                    // lock on the reference row => Guest-1, Guest-2 ... never collide
                    $ref = Guest::where('id', $refId)->lockForUpdate()->first();
                    if (!$ref) throw ValidationException::withMessages(['x' => 'Reference guest not found.']);
                    if ($ref->walk_in) throw ValidationException::withMessages(['x' => 'Select the main guest, not a walk-in guest.']);
                    $seq = (int) Guest::where('reference_id', $ref->id)->max('guest_seq') + 1;
                    return Guest::create($common + [
                        'name' => $ref->name . ' Guest-' . $seq,
                        'company' => $ref->company, 'zone' => $ref->zone, 'area' => $ref->area,
                        'note' => $rem !== '' ? $rem : null,
                        'reference_id' => $ref->id, 'guest_seq' => $seq,
                    ]);
                }
                if ($name === '' || $rem === '') {
                    throw ValidationException::withMessages(['x' => 'No reference guest selected: name and remarks are required.']);
                }
                return Guest::create($common + ['name' => mb_substr($name, 0, 255), 'note' => $rem]);
            });
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->flatten()->first()], 422);
        } catch (QueryException $e) {
            return response()->json(['message' => 'Could not save walk-in (duplicate). Try again.'], 422);
        }
        $this->log($r, 'walkin', $g->id, $g->name);
        return response()->json(['ok' => true, 'guest' => $this->present(collect([$g]))->first()]);
    }

    public function stats()
    {
        $tot = DB::table('guests')->selectRaw('COUNT(*) n, SUM(registered) r, SUM(gift_given) g, SUM(lunch_given) l')->first();
        $cats = DB::table('guests')->selectRaw('category, COUNT(*) n, SUM(registered) r')
            ->groupBy('category')->orderByDesc('n')->get();
        $booths = DB::table('guests')->where('registered', 1)->selectRaw('registered_by b, COUNT(*) n')
            ->groupBy('registered_by')->orderBy('b')->get();
        return response()->json([
            'total' => (int) $tot->n, 'registered' => (int) $tot->r,
            'gift' => (int) $tot->g, 'lunch' => (int) $tot->l,
            'categories' => $cats, 'booths' => $booths,
        ]);
    }
}
