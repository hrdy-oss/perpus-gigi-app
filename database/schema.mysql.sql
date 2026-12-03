-- Skema Perpustakaan Online (MySQL 5.7+/MariaDB 10.3+). Aman dijalankan berulang (idempotent).
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','member') NOT NULL DEFAULT 'member',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(150) NOT NULL,
  isbn VARCHAR(20) NULL,
  category VARCHAR(60) NOT NULL DEFAULT 'Umum',
  description TEXT NULL,
  stock INT NOT NULL DEFAULT 1,
  cover_key VARCHAR(255) NULL,
  content_key VARCHAR(255) NULL,
  content_size BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_books_category (category),
  INDEX idx_books_title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  book_id INT NOT NULL,
  borrowed_at DATETIME NOT NULL,
  due_at DATETIME NOT NULL,
  returned_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  INDEX idx_loans_user (user_id, returned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) PRIMARY KEY,
  data TEXT NOT NULL,
  updated_at INT NOT NULL,
  INDEX idx_sessions_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data awal. Admin: admin@perpus.test / Admin123!   Member: member@perpus.test / Member123!
INSERT IGNORE INTO users (id, name, email, password, role) VALUES
 (1, 'Administrator', 'admin@perpus.test', '$2y$10$QlRFHed43i3UfexnBWeljOhIOcTiulEL7eSp.avydQyLdebaYSv1u', 'admin'),
 (2, 'Anggota Contoh', 'member@perpus.test', '$2y$10$7t3paaVD.h1KILMwxb2/ceBPg.bxw7w6bjycpkLbIvXdXgf8X9WBu', 'member');

INSERT IGNORE INTO books (id, title, author, isbn, category, description, stock) VALUES
 (1, 'Laskar Pelangi', 'Andrea Hirata', '9789793062792', 'Novel', 'Kisah sepuluh anak Belitung yang berjuang menuntut ilmu di sekolah sederhana.', 3),
 (2, 'Bumi Manusia', 'Pramoedya Ananta Toer', '9789799731234', 'Novel', 'Roman sejarah tentang Minke di masa kolonial Hindia Belanda.', 2),
 (3, 'Filosofi Teras', 'Henry Manampiring', '9786024125189', 'Pengembangan Diri', 'Pengantar filosofi Stoa untuk kehidupan modern.', 4),
 (4, 'Cloud Computing Fundamentals', 'Tim Penulis Teknologi', '9780000000011', 'Teknologi', 'Konsep dasar IaaS, PaaS, SaaS, dan arsitektur cloud.', 5),
 (5, 'Jaringan Komputer', 'Andrew S. Tanenbaum', '9780000000028', 'Teknologi', 'Dasar jaringan komputer: lapisan, protokol, dan routing.', 2),
 (6, 'Sejarah Indonesia Modern', 'M.C. Ricklefs', '9780000000035', 'Sejarah', 'Sejarah Indonesia sejak 1200 hingga masa kini.', 2),
 (7, 'Atomic Habits', 'James Clear', '9786020633176', 'Pengembangan Diri', 'Cara membangun kebiasaan baik dengan perubahan kecil.', 3),
 (8, 'Dasar-Dasar Basis Data', 'Tim Penulis Teknologi', '9780000000042', 'Teknologi', 'Pemodelan data, SQL, dan normalisasi.', 3);
