#!/bin/bash
# Usage:  bash mysql_setup.sh 'DbPassword123'     (letters+digits only, run as root)
set -e
PASS="$1"
APP=/var/www/primitek-desk
[ "$(id -u)" = "0" ] || { echo "Run as root"; exit 1; }
[[ "$PASS" =~ ^[A-Za-z0-9]{8,}$ ]] || { echo "Give a DB password: 8+ letters/digits only (no symbols)"; exit 1; }
[ -f "$APP/artisan" ] || { echo "Laravel not found in $APP"; exit 1; }

echo "== install MySQL + PHP driver"
apt-get install -y mysql-server php-mysql
systemctl enable --now mysql

echo "== database + user"
mysql -e "CREATE DATABASE IF NOT EXISTS primitek CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS 'primitek'@'localhost' IDENTIFIED BY '$PASS';"
mysql -e "ALTER USER 'primitek'@'localhost' IDENTIFIED BY '$PASS';"
mysql -e "GRANT ALL PRIVILEGES ON primitek.* TO 'primitek'@'localhost'; FLUSH PRIVILEGES;"

echo "== durability settings (no data loss on crash / power cut)"
cat > /etc/mysql/mysql.conf.d/zz-primitek.cnf <<'CNF'
[mysqld]
innodb_flush_log_at_trx_commit=1
sync_binlog=1
binlog_expire_logs_seconds=604800
max_connections=100
CNF
systemctl restart mysql

echo "== .env -> mysql"
cd "$APP"
setenv() { if grep -q "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi; }
setenv DB_CONNECTION mysql
setenv DB_HOST 127.0.0.1
setenv DB_PORT 3306
setenv DB_DATABASE primitek
setenv DB_USERNAME primitek
setenv DB_PASSWORD "$PASS"
setenv SESSION_DRIVER file
setenv CACHE_STORE file

PHPV=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
systemctl restart php$PHPV-fpm

echo "== tables"
chown -R www-data:www-data "$APP"
sudo -u www-data php artisan config:clear
EXISTS=$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='primitek' AND table_name='guests'")
if [ "$EXISTS" = "0" ]; then
  sudo -u www-data php artisan migrate:fresh --seed --force
else
  echo "guests table already exists -> NOT wiping. Running normal migrate only."
  sudo -u www-data php artisan migrate --force
fi
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache

echo "== automatic backup every 10 minutes (kept 2 days) in /var/backups/primitek"
cat > /usr/local/bin/primitek-backup.sh <<'BK'
#!/bin/bash
D=/var/backups/primitek
mkdir -p "$D"
mysqldump --single-transaction primitek | gzip > "$D/primitek_$(date +%Y%m%d_%H%M).sql.gz"
find "$D" -name '*.sql.gz' -mmin +2880 -delete
BK
chmod +x /usr/local/bin/primitek-backup.sh
echo "*/10 * * * * root /usr/local/bin/primitek-backup.sh" > /etc/cron.d/primitek-backup
/usr/local/bin/primitek-backup.sh
ls -la /var/backups/primitek
echo "DONE. Open the site and log in."
