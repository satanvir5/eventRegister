<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['username' => 'admin'], [
            'name' => 'Admin', 'email' => 'admin@event.local',
            'password' => env('ADMIN_PASSWORD', 'admin@2026'),
            'role' => 'admin', 'booth' => 'ADMIN',
        ]);
        $n = (int) env('BOOTH_COUNT', 7);
        for ($i = 1; $i <= $n; $i++) {
            User::updateOrCreate(['username' => "booth{$i}"], [
                'name' => "Booth {$i}", 'email' => "booth{$i}@event.local",
                'password' => "booth{$i}@2026",
                'role' => 'booth', 'booth' => "Booth {$i}",
            ]);
        }
    }
}
