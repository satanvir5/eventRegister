<?php
namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Several booths write at once: use WAL + wait instead of "database is locked".
        try {
            if (config('database.default') === 'sqlite') {
                DB::select('PRAGMA journal_mode=WAL');
                DB::statement('PRAGMA busy_timeout=30000');
            }
        } catch (\Throwable $e) {
            // database file may not exist yet (before first migrate)
        }
    }
}
