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
    /** Envelope rows that exist but are not given to anyone yet. */
    public const NOT_ASSIGN = 'Not Assign';
    public const ASSIGNED = 'Assigned';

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

    public static function isNA($g): bool
    {
        return $g && strcasecmp(trim((string) $g->category), self::NOT_ASSIGN) === 0;
    }

    /** Real guests: everything except free (unregistered) "Not Assign" envelopes. */
    public static function real($q, string $p = '')
    {
        return $q->where(function ($w) use ($p) {
            $w->where($p . 'category', '<>', self::NOT_ASSIGN)->orWhere($p . 'registered', 1);
        });
    }

    /** Desk / admin search. A short number (1-6 digits) is an ENVELOPE number: match envelope/token only,
     *  never phone, address or name digits. Phone is searched only when 7+ digits are typed. */
    public static function applySearch($query, string $q): void
    {
        foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $like = '%' . $term . '%';
            if (preg_match('/^\d{1,6}$/', $term)) {
                $query->where(function ($w) use ($term, $like) {
                    $w->where('envelope_no', $term)->orWhere('envelope_no', 'like', $term . '%')->orWhere('token_no', 'like', $like);
                });
                continue;
            }
            $dd = preg_replace('/\D/', '', $term);
            $d = self::digits($term);
            $query->where(function ($w) use ($like, $dd, $d) {
                foreach (['name', 'zone', 'area', 'company', 'envelope_no', 'token_no', 'category', 'note'] as $c) {
                    $w->orWhere($c, 'like', $like);
                }
                if (strlen($dd) >= 7) {
                    $w->orWhere('phone', 'like', $like);
                    if (strlen($d) >= 7) $w->orWhere('phone_norm', 'like', '%' . $d . '%');
                }
            });
        }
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
            'action' => $action, 'guest_id' => $gid, 'detail' => mb_substr($detail, 0, 250),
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

    /** Run an action; turn business-rule / duplicate errors into a clean JSON message. */
    private function guard(callable $fn)
    {
        try {
            return $fn();
        } catch (\DomainException $e) {
            return $this->err($e->getMessage());
        } catch (ValidationException $e) {
            return $this->err((string) collect($e->errors())->flatten()->first());
        } catch (QueryException $e) {
            return $this->err('Duplicate value (envelope no, or same name + mobile already exists).');
        }
    }

    private function nextToken(): string
    {
        $q = fn () => DB::table('counters')->where('name', 'guest_token')->lockForUpdate()->first();
        $row = $q();
        if (!$row) {
            DB::table('counters')->insert(['name' => 'guest_token', 'value' => 100]);
            $row = $q();
        }
        $n = ((int) $row->value) + 1;
        DB::table('counters')->where('name', 'guest_token')->update(['value' => $n]);
        return 'G' . $n;
    }

    // ------------------------------------------------------------ pages / search
    public function index()
    {
        return view('desk', ['canWalkin' => self::canWalkin(auth()->user())]);
    }

    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $query = Guest::query();
        self::applySearch($query, $q);
        $f = $r->query('filter');
        $na = self::NOT_ASSIGN;
        if ($f === 'pending') $query->where('registered', 0)->where('category', '<>', $na);
        elseif ($f === 'registered') $query->where('registered', 1);
        elseif ($f === 'free') $query->where('category', $na)->where('registered', 0);
        elseif ($f === 'noenv') $query->whereNull('envelope_no')->where('category', '<>', $na);

        $query->orderByRaw('(category = ?) ASC', [$na]);          // "Not Assign" rows always last
        if ($f === 'free') $query->orderByRaw('(envelope_no + 0)');
        $query->orderByRaw('(envelope_no = ?) DESC', [$q]);
        if (preg_match('/^\d{1,6}$/', $q)) $query->orderByRaw('(envelope_no + 0)');   // 18 -> 18, 180, 181 ...
        $rows = $query->orderBy('registered')
            ->orderBy('name')
            ->limit(40)->get();
        return response()->json($this->present($rows));
    }

    /** Envelopes that exist but were not given to anyone (category "Not Assign"). */
    public function freeEnvelopes(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $base = fn () => Guest::where('category', self::NOT_ASSIGN)->where('registered', 0)->whereNotNull('envelope_no');
        $items = $base()->when($q !== '', fn ($x) => $x->where('envelope_no', 'like', '%' . $q . '%'))
            ->orderByRaw('(envelope_no + 0)')->limit(40)->get(['id', 'envelope_no']);
        return response()->json(['items' => $items, 'total' => $base()->count()]);
    }

    // ------------------------------------------------------------ envelope: assign / fill / move
    private function newGuestData(Request $r): array
    {
        $d = $r->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:50',
            'company' => 'nullable|string|max:255',
            'zone' => 'nullable|string|max:100',
            'area' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:1000',
        ]);
        $cat = trim($d['category'] ?? '') ?: self::ASSIGNED;
        if (strcasecmp($cat, self::NOT_ASSIGN) === 0) $cat = self::ASSIGNED;
        $phone = trim($d['phone'] ?? '') ?: null;
        $pn = $phone ? (self::digits($phone) ?: null) : null;
        return [
            'name' => trim($d['name']), 'category' => $cat, 'phone' => $phone, 'phone_norm' => $pn,
            'company' => trim($d['company'] ?? '') ?: null, 'zone' => trim($d['zone'] ?? '') ?: null,
            'area' => trim($d['area'] ?? '') ?: null, 'note' => trim($d['remarks'] ?? '') ?: null,
        ];
    }

    private function assertNameFree(string $name, ?string $pn, int $ignoreId = 0): void
    {
        if ($pn && Guest::where('name', $name)->where('phone_norm', $pn)->where('id', '<>', $ignoreId)->exists()) {
            throw new \DomainException('Same name + mobile already exists.');
        }
    }

    private function assertCanTakeEnvelope($t, int $exceptId): void
    {
        if (!$t) throw new \DomainException('Guest not found.');
        if ($t->id === $exceptId) throw new \DomainException('Choose a different guest.');
        if (self::isNA($t)) throw new \DomainException('Select a real guest, not a "Not Assign" envelope.');
        if ($t->envelope_no !== null) throw new \DomainException("{$t->name} already has envelope {$t->envelope_no}.");
    }

    /** A guest WITHOUT envelope gets one of the free ("Not Assign") envelopes. */
    public function assignEnvelope(Request $r, int $id)
    {
        return $this->guard(function () use ($r, $id) {
            $eid = (int) $r->input('envelope_id');
            $no = self::cleanEnv($r->input('envelope_no'));
            $env = DB::transaction(function () use ($id, $eid, $no) {
                $g = Guest::where('id', $id)->lockForUpdate()->first();
                if (!$g) throw new \DomainException('Guest not found.');
                if (self::isNA($g)) throw new \DomainException('Use "Assign name" on a Not Assign envelope.');
                if ($g->envelope_no !== null) throw new \DomainException("Guest already has envelope {$g->envelope_no}.");
                $ph = $eid ? Guest::where('id', $eid)->lockForUpdate()->first()
                    : ($no ? Guest::where('envelope_no', $no)->lockForUpdate()->first() : null);
                if ($ph) {
                    if (!self::isNA($ph) || $ph->registered) {
                        throw new \DomainException("Envelope {$ph->envelope_no} is already given to: {$ph->name}");
                    }
                    $env = $ph->envelope_no;
                    $ph->delete();                       // the empty placeholder row disappears
                } elseif ($eid) {
                    throw new \DomainException('That envelope is no longer available.');
                } elseif ($no) {
                    $env = $no;                          // number not in the list at all
                } else {
                    throw new \DomainException('Select an envelope.');
                }
                Guest::where('id', $id)->whereNull('envelope_no')->update(['envelope_no' => $env]);
                return $env;
            });
            $this->log($r, 'assign-env', $id, "envelope {$env}");
            return response()->json(['ok' => true, 'envelope_no' => $env]);
        });
    }

    /** A "Not Assign" envelope gets a person: an existing guest (no envelope) or a brand-new name. */
    public function fillEnvelope(Request $r, int $id)
    {
        return $this->guard(function () use ($r, $id) {
            $mode = $r->input('mode');
            $new = $mode === 'new' ? $this->newGuestData($r) : null;
            $tid = (int) $r->input('guest_id');
            [$env, $who] = DB::transaction(function () use ($id, $mode, $new, $tid) {
                $ph = Guest::where('id', $id)->lockForUpdate()->first();
                if (!$ph || !self::isNA($ph)) throw new \DomainException('This envelope is not in "Not Assign" state.');
                $env = $ph->envelope_no;
                if ($mode === 'existing') {
                    $t = Guest::where('id', $tid)->lockForUpdate()->first();
                    $this->assertCanTakeEnvelope($t, $ph->id);
                    $carry = ['envelope_no' => $env];
                    if ($ph->registered) {                 // already registered as "Not Assign": keep that status
                        if ($t->registered) throw new \DomainException("{$t->name} is already registered, and this envelope was registered too.");
                        $carry += ['registered' => 1, 'registered_at' => $ph->registered_at, 'registered_by' => $ph->registered_by,
                            'gift_given' => $ph->gift_given, 'gift_at' => $ph->gift_at, 'gift_by' => $ph->gift_by,
                            'lunch_given' => $ph->lunch_given, 'lunch_at' => $ph->lunch_at, 'lunch_by' => $ph->lunch_by];
                    }
                    $ph->delete();
                    Guest::where('id', $t->id)->update($carry);
                    return [$env, $t->name];
                }
                if ($mode !== 'new') throw new \DomainException('Choose an existing guest or enter a new name.');
                $this->assertNameFree($new['name'], $new['phone_norm'], $ph->id);
                $ph->update($new);                        // category becomes "Assigned" (or the one chosen)
                return [$env, $new['name']];
            });
            $this->log($r, 'fill-env', $id, "envelope {$env} -> {$who}");
            return response()->json(['ok' => true, 'envelope_no' => $env]);
        });
    }

    /** Move an envelope from one person to another (existing guest without envelope, or new name). */
    public function moveEnvelope(Request $r, int $id)
    {
        return $this->guard(function () use ($r, $id) {
            $mode = $r->input('mode');
            $new = $mode === 'new' ? $this->newGuestData($r) : null;
            $tid = (int) $r->input('guest_id');
            [$env, $from, $to] = DB::transaction(function () use ($id, $mode, $new, $tid) {
                $s = Guest::where('id', $id)->lockForUpdate()->first();
                if (!$s || $s->envelope_no === null || self::isNA($s)) throw new \DomainException('This guest has no envelope to move.');
                $env = $s->envelope_no;
                if ($mode === 'existing') {
                    $t = Guest::where('id', $tid)->lockForUpdate()->first();
                    $this->assertCanTakeEnvelope($t, $s->id);
                    Guest::where('id', $s->id)->update(['envelope_no' => null]);
                    Guest::where('id', $t->id)->update(['envelope_no' => $env]);
                    return [$env, $s->name, $t->name];
                }
                if ($mode !== 'new') throw new \DomainException('Choose an existing guest or enter a new name.');
                $this->assertNameFree($new['name'], $new['phone_norm']);
                Guest::where('id', $s->id)->update(['envelope_no' => null]);
                Guest::create($new + ['envelope_no' => $env]);
                return [$env, $s->name, $new['name']];
            });
            $this->log($r, 'move-env', $id, "envelope {$env}: {$from} -> {$to}");
            return response()->json(['ok' => true, 'envelope_no' => $env]);
        });
    }

    // ------------------------------------------------------------ register / gift / lunch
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

    // ------------------------------------------------------------ walk-in (admin + booth7)
    public function walkinNext(Request $r, int $id)
    {
        abort_unless(self::canWalkin($r->user()), 403, 'Walk-in is not allowed for this user');
        $g = Guest::findOrFail($id);
        if ($g->walk_in || self::isNA($g)) return $this->err('Select the main guest, not a walk-in / Not Assign row');
        $seq = (int) Guest::where('reference_id', $g->id)->max('guest_seq') + 1;
        return response()->json(['ok' => true, 'next_name' => $g->name . ' Guest-' . $seq]);
    }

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
                $common = ['walk_in' => 1, 'registered' => 1, 'registered_at' => $t, 'registered_by' => $who,
                    'category' => 'Guest', 'token_no' => $this->nextToken()];
                if ($refId) {
                    // lock on the reference row => Guest-1, Guest-2 ... never collide
                    $ref = Guest::where('id', $refId)->lockForUpdate()->first();
                    if (!$ref) throw ValidationException::withMessages(['x' => 'Reference guest not found.']);
                    if ($ref->walk_in || self::isNA($ref)) throw ValidationException::withMessages(['x' => 'Select the main guest, not a walk-in / Not Assign row.']);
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
        $this->log($r, 'walkin', $g->id, $g->name . ' ' . $g->token_no);
        return response()->json(['ok' => true, 'guest' => $this->present(collect([$g]))->first()]);
    }

    public function stats()
    {
        $na = self::NOT_ASSIGN;
        $g = fn () => self::real(DB::table('guests'));
        $tot = $g()->selectRaw('COUNT(*) n, SUM(registered) r, SUM(gift_given) g, SUM(lunch_given) l')->first();
        $cats = $g()->selectRaw('category, COUNT(*) n, SUM(registered) r')->groupBy('category')->orderByDesc('n')->get();
        $booths = $g()->where('registered', 1)->selectRaw('registered_by b, COUNT(*) n')->groupBy('registered_by')->orderBy('b')->get();
        return response()->json([
            'total' => (int) $tot->n, 'registered' => (int) $tot->r,
            'gift' => (int) $tot->g, 'lunch' => (int) $tot->l,
            'free_env' => DB::table('guests')->where('category', $na)->where('registered', 0)->count(),
            'with_env' => $g()->whereNotNull('envelope_no')->count(),
            'categories' => $cats, 'booths' => $booths,
        ]);
    }
}
