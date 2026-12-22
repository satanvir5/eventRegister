<?php
namespace App\Http\Controllers;

use App\Models\Guest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeskController extends Controller
{
    public static function ts(): string
    {
        return now('Asia/Dhaka')->format('Y-m-d H:i:s');
    }

    public static function digits(?string $s): string
    {
        return preg_replace('/\D/', '', (string) $s);
    }

    private function log(Request $r, string $action, ?int $gid, string $detail = ''): void
    {
        DB::table('activity_logs')->insert([
            'at' => self::ts(), 'user' => $r->user()->username,
            'action' => $action, 'guest_id' => $gid, 'detail' => $detail,
        ]);
    }

    public function index()
    {
        return view('desk');
    }

    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $query = Guest::query();
        foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $like = '%' . $term . '%';
            $d = self::digits($term);
            $query->where(function ($w) use ($like, $d) {
                foreach (['name', 'zone', 'area', 'company', 'envelope_no', 'phone', 'category'] as $c) {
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
            ->orderByRaw('name COLLATE NOCASE')
            ->limit(40)->get()->makeHidden('phone_norm');
        return response()->json($rows);
    }

    public function action(Request $r, int $id, string $action)
    {
        $u = $r->user();
        $who = $u->role === 'admin' ? 'Admin' : $u->booth;
        $t = self::ts();
        Guest::findOrFail($id);
        $base = fn () => Guest::where('id', $id);

        if (in_array($action, ['unregister', 'ungift', 'unlunch']) && $u->role !== 'admin') {
            return response()->json(['error' => 'Admin only'], 403);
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
            'guest' => Guest::find($id)->makeHidden('phone_norm'),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:200',
            'envelope_no' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:30',
            'company' => 'nullable|string|max:200',
            'zone' => 'nullable|string|max:100',
            'area' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
        ]);
        $u = $r->user();
        $g = Guest::create([
            'envelope_no' => $d['envelope_no'] ?? '', 'name' => trim($d['name']),
            'category' => $d['category'] ?? 'Other', 'company' => $d['company'] ?? '',
            'zone' => $d['zone'] ?? '', 'area' => $d['area'] ?? '',
            'phone' => $d['phone'] ?? '', 'phone_norm' => self::digits($d['phone'] ?? ''),
            'walk_in' => 1, 'registered' => 1,
            'registered_at' => self::ts(),
            'registered_by' => $u->role === 'admin' ? 'Admin' : $u->booth,
        ]);
        $this->log($r, 'walkin', $g->id, $g->name);
        return response()->json(['ok' => true, 'guest' => $g->makeHidden('phone_norm')]);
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
