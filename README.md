# Pustaka Emas: Perpustakaan Online

Aplikasi web perpustakaan (PHP 8 + Apache + MySQL + S3) untuk soal LKS Cloud Computing.
Fitur: katalog dan pencarian, daftar/login, pinjam dan kembalikan buku (maks. 3 buku, 7 hari), panel admin (ringkasan, CRUD buku, unggah sampul dan PDF isi buku, semua pinjaman), baca PDF oleh anggota yang masih meminjam buku tersebut, serta endpoint `/healthz.php` untuk health check ALB.

Rancangan agar siap di-cloud:
- Sesi login disimpan di database, sehingga aman di belakang load balancer tanpa sticky session.
- Sampul buku disimpan di S3 (bucket privat, tampil lewat URL bertanda tangan 5 menit). Jika S3 tidak dikonfigurasi, jatuh ke disk lokal (hanya cocok untuk satu server).
- PDF buku disimpan privat di S3 atau di `storage/books` di luar DocumentRoot; endpoint baca mensyaratkan anggota memiliki pinjaman yang belum dikembalikan.
- Tidak butuh IAM Role: kredensial dibaca dari `/etc/perpustakaan.env`. Mendukung kredensial sementara akun lab (`AWS_SESSION_TOKEN`).
- Tanpa SDK AWS: tanda tangan SigV4 ditulis sendiri di `src/S3.php`.

## Struktur

```
public/      DocumentRoot (halaman web, admin/, uploads/, assets/)
src/         bootstrap.php (env, DB, sesi, penyimpanan), layout.php (shell UI), S3.php
database/    schema.mysql.sql (produksi), schema.sqlite.sql (uji lokal), migrasi PDF
deploy/      userdata.sh (EC2 User Data), update-credentials.sh
tests/       smoke.sh, s3_signature_test.php
.env.sample  contoh konfigurasi
```

## Menjalankan di komputer sendiri (tanpa MySQL)

```bash
export DB_DRIVER=sqlite DB_SQLITE_PATH=/tmp/perpus.sqlite DEBUG_MODE=true APP_ENV_FILE=/nonexistent
php -r '(new PDO("sqlite:".getenv("DB_SQLITE_PATH")))->exec(file_get_contents("database/schema.sqlite.sql"));'
php -d upload_max_filesize=52M -d post_max_size=54M -d memory_limit=256M -S 127.0.0.1:8080 -t public
```

Uji otomatis: `bash tests/smoke.sh` dan `php tests/s3_signature_test.php`.

## Akun demo

- Admin: `admin@perpus.test` / `Admin123!`
- Anggota: `member@perpus.test` / `Member123!`

## Deploy ke AWS

Ikuti bagian "Pembahasan" pada dokumen soal. Ringkasnya: buat security group, bucket S3, RDS MySQL dengan database `perpustakaan`, lalu EC2 dengan `deploy/userdata.sh` sebagai User Data, kemudian Target Group dan ALB.

Konfigurasi dibaca berurutan dari `/etc/perpustakaan.env` lalu `.env` di root proyek (lihat `.env.sample`). Jangan meng-commit `.env`.

Pada instalasi MySQL lama, jalankan `database/migrate-book-pdf.mysql.sql` (skrip User Data baru menjalankannya otomatis). Untuk SQLite lama, jalankan `database/migrate-book-pdf.sqlite.sql` satu kali; database baru mendapat kolom PDF dari `schema.sqlite.sql`.
# perpus-gigi-app
