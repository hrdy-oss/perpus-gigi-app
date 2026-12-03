#!/bin/bash
# EC2 User Data untuk Amazon Linux 2023. TIDAK memerlukan IAM Role / Instance Profile.
# Edit blok KONFIGURASI, lalu tempel ke Launch Template > Advanced details > User data.
set -euxo pipefail
exec > >(tee /var/log/perpus-userdata.log) 2>&1

############ KONFIGURASI (WAJIB DIEDIT) ############
REPO_URL="https://github.com/USERNAME/perpustakaan-online.git"
DB_HOST="perpus-db.xxxxxxxx.ap-southeast-1.rds.amazonaws.com"
DB_NAME="perpustakaan"
DB_USER="admin"
DB_PASS="GantiPasswordIni"
AWS_S3_BUCKET="perpus-cover-namakamu-123"
AWS_REGION="ap-southeast-1"
AWS_ACCESS_KEY_ID="AKIA_ATAU_ASIA_XXXX"
AWS_SECRET_ACCESS_KEY="XXXX"
AWS_SESSION_TOKEN=""        # isi jika kredensial lab sementara (ASIA...)
#####################################################

dnf install -y httpd php8.2 php8.2-mysqlnd php8.2-pdo php8.2-mbstring php8.2-xml php8.2-curl mariadb105 git

# Kode aplikasi; DocumentRoot diarahkan ke folder public/
git clone "$REPO_URL" /var/www/app
rm -rf /var/www/html
ln -s /var/www/app/public /var/www/html
chown -R apache:apache /var/www/app/public/uploads
install -d -o apache -g apache -m 750 /var/www/app/storage/books

# Konfigurasi di luar DocumentRoot (dibaca aplikasi pada setiap request)
cat > /etc/perpustakaan.env <<ENVFILE
DB_HOST=$DB_HOST
DB_NAME=$DB_NAME
DB_USER=$DB_USER
DB_PASS=$DB_PASS
AWS_S3_BUCKET=$AWS_S3_BUCKET
AWS_REGION=$AWS_REGION
AWS_ACCESS_KEY_ID=$AWS_ACCESS_KEY_ID
AWS_SECRET_ACCESS_KEY=$AWS_SECRET_ACCESS_KEY
AWS_SESSION_TOKEN=$AWS_SESSION_TOKEN
SESSION_DRIVER=db
ENVFILE
chown root:apache /etc/perpustakaan.env
chmod 640 /etc/perpustakaan.env

printf 'upload_max_filesize=52M\npost_max_size=54M\nmemory_limit=256M\n' > /etc/php.d/99-perpus.ini

systemctl enable --now httpd

# Impor skema (idempotent, aman dijalankan banyak instance sekaligus). Ulangi sampai RDS siap.
for i in $(seq 1 30); do
  if mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < /var/www/app/database/schema.mysql.sql \
    && mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < /var/www/app/database/migrate-book-pdf.mysql.sql; then
    echo "Skema berhasil diimpor"; break
  fi
  echo "RDS belum siap ($i/30)"; sleep 10
done
