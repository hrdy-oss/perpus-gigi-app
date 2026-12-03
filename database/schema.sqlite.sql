-- Hanya untuk uji lokal (DB_DRIVER=sqlite). Produksi memakai schema.mysql.sql.
PRAGMA foreign_keys = ON;
CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'member', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS books (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, author TEXT NOT NULL, isbn TEXT, category TEXT NOT NULL DEFAULT 'Umum', description TEXT, stock INTEGER NOT NULL DEFAULT 1, cover_key TEXT, content_key TEXT, content_size INTEGER, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS loans (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, book_id INTEGER NOT NULL REFERENCES books(id) ON DELETE CASCADE, borrowed_at TEXT NOT NULL, due_at TEXT NOT NULL, returned_at TEXT);
CREATE TABLE IF NOT EXISTS sessions (id TEXT PRIMARY KEY, data TEXT NOT NULL, updated_at INTEGER NOT NULL);
INSERT OR IGNORE INTO users (id, name, email, password, role) VALUES
 (1, 'Administrator', 'admin@perpus.test', '$2y$10$QlRFHed43i3UfexnBWeljOhIOcTiulEL7eSp.avydQyLdebaYSv1u', 'admin'),
 (2, 'Anggota Contoh', 'member@perpus.test', '$2y$10$7t3paaVD.h1KILMwxb2/ceBPg.bxw7w6bjycpkLbIvXdXgf8X9WBu', 'member');
INSERT OR IGNORE INTO books (id, title, author, isbn, category, description, stock) VALUES
 (1, 'Laskar Pelangi', 'Andrea Hirata', '9789793062792', 'Novel', 'Kisah sepuluh anak Belitung.', 3),
 (2, 'Cloud Computing Fundamentals', 'Tim Penulis Teknologi', '9780000000011', 'Teknologi', 'Konsep dasar IaaS, PaaS, SaaS.', 1);
