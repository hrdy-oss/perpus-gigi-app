#!/bin/bash
# Uji lokal tanpa MySQL: pakai SQLite + PHP built-in server.
# Jalankan dari root proyek:  bash tests/smoke.sh
set -e
cd "$(dirname "$0")/.."
export DB_DRIVER=sqlite DB_SQLITE_PATH=/tmp/perpus-test.sqlite DEBUG_MODE=true APP_ENV_FILE=/nonexistent
rm -f "$DB_SQLITE_PATH" /tmp/cj
php -r '(new PDO("sqlite:".getenv("DB_SQLITE_PATH")))->exec(file_get_contents("database/schema.sqlite.sql"));'
php -S 127.0.0.1:8099 -t public >/tmp/perpus-server.log 2>&1 &
PID=$!
trap 'kill $PID 2>/dev/null' EXIT
sleep 1
H=127.0.0.1:8099
export NO_PROXY=127.0.0.1 no_proxy=127.0.0.1
C="curl -s -b /tmp/cj -c /tmp/cj"
ok() { echo "PASS: $1"; }
bad() { echo "FAIL: $1"; exit 1; }
csrf() { grep -o 'name="_csrf" value="[^"]*"' | head -1 | cut -d'"' -f4; }

[ "$($C -o /dev/null -w '%{http_code}' $H/healthz.php)" = 200 ] && ok healthz || bad healthz
$C $H/ | grep -q "Laskar Pelangi" && ok katalog || bad katalog
$C "$H/?q=cloud" | grep -q "Cloud Computing" && ok pencarian || bad pencarian

T=$($C $H/login.php | csrf)
$C -o /dev/null -d "_csrf=$T&email=member@perpus.test&password=Member123!" $H/login.php
$C $H/my-loans.php | grep -q "Pinjaman Saya" && ok login-member || bad login-member

T=$($C "$H/book.php?id=2" | csrf)
$C -o /dev/null -d "_csrf=$T" "$H/book.php?id=2"
$C $H/my-loans.php | grep -q "Cloud Computing" && ok pinjam || bad pinjam
$C "$H/book.php?id=2" | grep -q "Stok sedang habis" && ok stok-habis || bad stok-habis
[ "$($C -o /dev/null -w '%{http_code}' $H/admin/books.php)" = 403 ] && ok member-ditolak-admin || bad member-ditolak-admin

PAGE=$($C $H/my-loans.php)
L=$(echo "$PAGE" | grep -o 'name="loan_id" value="[0-9]*"' | head -1 | grep -o '[0-9]*"$' | tr -d '"')
T=$(echo "$PAGE" | csrf)
$C -o /dev/null -d "_csrf=$T&loan_id=$L" $H/my-loans.php
$C "$H/book.php?id=2" | grep -q "Pinjam buku ini" && ok kembalikan || bad kembalikan

# admin
rm -f /tmp/cj
T=$($C $H/login.php | csrf)
$C -o /dev/null -d "_csrf=$T&email=admin@perpus.test&password=Admin123!" $H/login.php
[ "$($C -o /dev/null -w '%{http_code}' $H/admin/books.php)" = 200 ] && ok admin-buku || bad admin-buku
[ "$($C -o /dev/null -w '%{http_code}' $H/admin/loans.php)" = 200 ] && ok admin-pinjaman || bad admin-pinjaman
echo "SEMUA TES LULUS"
