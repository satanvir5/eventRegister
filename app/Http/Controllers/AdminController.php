<?php
namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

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
        'note' => ['note', 'notes', 'remarks', 'remark'],
    ];

    public function index()
    {
        return view('admin', ['users' => User::orderBy('role')->orderBy('username')->get()]);
    }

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

        $added = $skipped = 0;
        DB::transaction(function () use ($r, $rows, $map, &$added, &$skipped) {
            if ($r->input('mode') === 'replace') Guest::query()->delete();
            $existing = array_flip(Guest::whereNotNull('envelope_no')->where('envelope_no', '<>', '')->pluck('envelope_no')->all());
            $batch = [];
            foreach (array_slice($rows, 1) as $row) {
                $g = [];
                foreach ($map as $k => $i) $g[$k] = trim((string) ($row[$i] ?? ''));
                if (($g['name'] ?? '') === '') continue;
                $env = $g['envelope_no'] ?? '';
                if ($env !== '' && isset($existing[$env])) { $skipped++; continue; }
                if ($env !== '') $existing[$env] = true;
                $batch[] = [
                    'envelope_no' => $env, 'name' => $g['name'],
                    'category' => ($g['category'] ?? '') ?: 'Other',
                    'company' => $g['company'] ?? '', 'zone' => $g['zone'] ?? '',
                    'area' => $g['area'] ?? '', 'phone' => $g['phone'] ?? '',
                    'phone_norm' => DeskController::digits($g['phone'] ?? ''),
                    'note' => $g['note'] ?? '',
                ];
                $added++;
                if (count($batch) >= 200) { Guest::insert($batch); $batch = []; }
            }
            if ($batch) Guest::insert($batch);
            DB::table('activity_logs')->insert([
                'at' => DeskController::ts(), 'user' => $r->user()->username, 'action' => 'upload',
                'guest_id' => null, 'detail' => "+{$added}, duplicates skipped {$skipped}",
            ]);
        });
        return back()->with('msg', "Imported {$added} guests. Skipped {$skipped} duplicates (same envelope no.).");
    }

    public function password(Request $r)
    {
        $d = $r->validate(['uid' => 'required|integer|exists:users,id', 'password' => 'required|string|min:4']);
        $u = User::findOrFail($d['uid']);
        $u->password = $d['password'];   // 'hashed' cast hashes it
        $u->save();
        return back()->with('msg', 'Password updated for ' . $u->username);
    }

    public function exportCsv()
    {
        $cols = ['envelope_no', 'name', 'category', 'company', 'zone', 'area', 'phone', 'registered', 'registered_at',
            'registered_by', 'gift_given', 'gift_at', 'gift_by', 'lunch_given', 'lunch_at', 'lunch_by', 'walk_in', 'note'];
        return response()->streamDownload(function () use ($cols) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $cols);
            Guest::orderBy('name')->select($cols)->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $g) fputcsv($out, array_values($g->getAttributes()));
            });
            fclose($out);
        }, 'guests_export.csv', ['Content-Type' => 'text/csv']);
    }

    public function backup()
    {
        $path = config('database.connections.sqlite.database');
        try { DB::select('PRAGMA wal_checkpoint(TRUNCATE)'); } catch (\Throwable $e) {}
        return response()->download($path, 'event_backup.sqlite');
    }
}
