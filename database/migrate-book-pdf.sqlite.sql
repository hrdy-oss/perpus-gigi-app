-- Jalankan satu kali pada database SQLite lama. Skema baru sudah memiliki kolom ini.
ALTER TABLE books ADD COLUMN content_key TEXT;
ALTER TABLE books ADD COLUMN content_size INTEGER;
