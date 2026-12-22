# Primitek Guest Desk — Laravel version

Requires PHP 8.2+, Composer, extensions: sqlite3 (pdo_sqlite), mbstring, xml, zip, gd, fileinfo.
Works on Laravel 11 / 12.

## Setup (5 minutes)
```
composer create-project laravel/laravel primitek-desk
cd primitek-desk
composer require phpoffice/phpspreadsheet
```
1. Copy everything from this "overlay" folder INTO the project, overwriting existing files
   (routes/web.php, app/Models/User.php, app/Providers/AppServiceProvider.php,
   database/seeders/DatabaseSeeder.php).
2. Edit `.env` using the lines in `env-additions.txt`.
3. `php artisan migrate --seed`        (answer "yes" if it asks to create database.sqlite)
4. `php artisan serve --host=0.0.0.0 --port=8000`
   (Linux/Mac, more parallel requests:  `PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=0.0.0.0 --port=8000`)

Logins: admin / admin@2026 ; booth1..booth7 / booth1@2026 .. booth7@2026  (change them in Admin page).

## Free public link for one day
`cloudflared tunnel --url http://localhost:8000`  → prints an https URL for all booths.
(Or keep everyone on the same WiFi and open http://<laptop-ip>:8000.)

## Reset everything
`php artisan migrate:fresh --seed`
