<?php
require __DIR__ . '/../../src/bootstrap.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$b = ['title' => '', 'author' => '', 'isbn' => '', 'category' => 'Umum', 'description' => '', 'stock' => 1, 'cover_key' => null, 'content_key' => null, 'content_size' => null];
if ($id) {
    $st = db()->prepare('SELECT * FROM books WHERE id = ?');
    $st->execute([$id]);
    $b = $st->fetch() ?: redirect('/admin/books.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = [
        trim($_POST['title'] ?? ''), trim($_POST['author'] ?? ''), trim($_POST['isbn'] ?? '') ?: null,
        trim($_POST['category'] ?? '') ?: 'Umum', trim($_POST['description'] ?? '') ?: null, max(0, (int)($_POST['stock'] ?? 0)),
    ];
    if ($f[0] === '' || $f[1] === '') { flash('Judul dan penulis wajib diisi.', 'err'); redirect($_SERVER['REQUEST_URI']); }
    $newCover = null;
    $newPdf = null;
    try {
        $cover = $b['cover_key'];
        if (!empty($_FILES['cover']['name'])) {
            $new = store_cover($_FILES['cover']);
            $newCover = $new;
            $cover = $new;
        }
        $pdfKey = $b['content_key'];
        $pdfSize = $b['content_size'];
        if (!empty($_FILES['book_pdf']['name'])) {
            $storedPdf = store_book_pdf($_FILES['book_pdf']);
            $newPdf = $storedPdf['key'];
            $pdfKey = $storedPdf['key'];
            $pdfSize = $storedPdf['size'];
        } elseif (!empty($_POST['remove_pdf'])) {
            $pdfKey = null;
            $pdfSize = null;
        }
        if ($id) {
            db()->prepare('UPDATE books SET title=?, author=?, isbn=?, category=?, description=?, stock=?, cover_key=?, content_key=?, content_size=? WHERE id=?')
                ->execute([...$f, $cover, $pdfKey, $pdfSize, $id]);
        } else {
            db()->prepare('INSERT INTO books (title, author, isbn, category, description, stock, cover_key, content_key, content_size, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([...$f, $cover, $pdfKey, $pdfSize, date('Y-m-d H:i:s')]);
        }
        if ($newCover && $b['cover_key'] !== $newCover) delete_cover($b['cover_key']);
        if ($b['content_key'] !== $pdfKey) delete_book_pdf($b['content_key']);
        flash('Buku disimpan.');
        redirect('/admin/books.php');
    } catch (Throwable $ex) {
        if ($newCover) delete_cover($newCover);
        if ($newPdf) delete_book_pdf($newPdf);
        error_log('book-form: ' . $ex->getMessage());
        flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Buku gagal disimpan. Periksa konfigurasi database dan penyimpanan.', 'err');
        redirect($_SERVER['REQUEST_URI']);
    }
}

$coverUrl = $id ? '/cover.php?id=' . $id . '&v=' . urlencode((string)($b['cover_key'] ?? 'none')) : null;

page_header($id ? 'Ubah Buku' : 'Tambah Buku', ['active' => 'admin-books']);
page_heading($id ? 'Ubah Buku' : 'Tambah Buku', $id ? 'Perbarui informasi buku tanpa mengubah alur validasi yang sudah ada.' : 'Lengkapi informasi buku untuk menambahkannya ke koleksi perpustakaan.', '<a class="btn btn--ghost btn--sm" href="/admin/books.php">' . icon('arrow-left', 15) . ' Kembali</a>', [['Dashboard Admin', '/admin/index.php'], ['Kelola Buku', '/admin/books.php'], [$id ? 'Ubah Buku' : 'Tambah Buku', '']]);
?>

<form class="form-grid" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="form-card">
    <h2 class="form-section-title">Informasi Buku</h2>
    <div class="field field--required">
      <label for="title">Judul</label>
      <input id="title" name="title" required maxlength="200" value="<?= e($b['title']) ?>" placeholder="Contoh: Laskar Pelangi">
    </div>
    <div class="form-row">
      <div class="field field--required">
        <label for="author">Penulis</label>
        <input id="author" name="author" required maxlength="150" value="<?= e($b['author']) ?>" placeholder="Nama penulis">
      </div>
      <div class="field">
        <label for="isbn">ISBN</label>
        <input id="isbn" name="isbn" maxlength="20" value="<?= e($b['isbn']) ?>" placeholder="978…">
        <span class="hint">Opsional. Gunakan format ISBN tanpa spasi.</span>
      </div>
    </div>
    <div class="form-row">
      <div class="field">
        <label for="category">Kategori</label>
        <input id="category" name="category" maxlength="60" value="<?= e($b['category']) ?>" placeholder="Umum">
      </div>
      <div class="field">
        <label for="stock">Stok</label>
        <input id="stock" type="number" min="0" name="stock" value="<?= (int)$b['stock'] ?>">
        <span class="hint">Jumlah eksemplar yang tersedia.</span>
      </div>
    </div>
    <div class="field">
      <label for="description">Deskripsi</label>
      <textarea id="description" name="description" rows="6" placeholder="Tuliskan deskripsi singkat buku..."><?= e($b['description']) ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit"><?= icon('check-circle', 16) ?> Simpan Buku</button>
      <a class="btn btn--ghost" href="/admin/books.php">Batal</a>
    </div>
  </div>

  <div class="admin-stack">
    <div class="form-card">
      <h2 class="form-section-title">Sampul Buku</h2>
      <div class="cover-preview <?= $coverUrl ? '' : 'cover-preview--empty' ?>" data-cover-preview>
        <?php if ($coverUrl): ?>
          <img src="<?= e($coverUrl) ?>" alt="Pratinjau sampul <?= e($b['title']) ?>">
        <?php else: ?>
          <?= icon('image', 38) ?>
        <?php endif; ?>
      </div>
      <div class="file-drop">
        <?= icon('upload', 22) ?>
        <strong>Unggah sampul</strong>
        <p>JPG, PNG, atau WEBP · maks. 2 MB</p>
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" aria-label="Pilih file sampul" data-cover-input style="margin-top:10px;font-size:11px">
      </div>
      <?php if ($id): ?><p class="hint" style="margin-top:10px">Biarkan kosong jika tidak ingin mengganti sampul saat ini.</p><?php endif; ?>
    </div>

    <div class="form-card">
      <h2 class="form-section-title">Isi Buku (PDF)</h2>
      <?php if (!empty($b['content_key'])): ?>
        <p class="detail-rule"><?= icon('check-circle', 14) ?><span>PDF tersedia · <?= number_format(((int)$b['content_size']) / 1048576, 1) ?> MB</span></p>
        <a class="btn btn--soft btn--sm" href="/book.php?id=<?= (int)$id ?>#pdf-reader"><?= icon('book-open', 14) ?> Pratinjau PDF
        </a>
        <label class="hint" style="display:flex;align-items:center;gap:7px;margin:10px 0">
          <input type="checkbox" name="remove_pdf" value="1"> Hapus PDF saat menyimpan
        </label>
      <?php else: ?>
        <p class="hint" style="margin-bottom:10px">Belum ada PDF untuk buku ini.</p>
      <?php endif; ?>
      <div class="file-drop">
        <?= icon('upload', 22) ?>
        <strong><?= !empty($b['content_key']) ? 'Ganti PDF' : 'Unggah PDF buku' ?></strong>
        <p>PDF · maksimal 50 MB</p>
        <input type="file" name="book_pdf" accept="application/pdf,.pdf" aria-label="Pilih isi buku PDF" style="margin-top:10px;font-size:11px">
      </div>
      <p class="hint" style="margin-top:10px">Admin dapat membaca PDF. Anggota dapat membacanya selama masih meminjam buku.</p>
    </div>

    <div class="form-card">
      <h2 class="form-section-title">Ringkasan</h2>
      <div class="detail-rule"><?= icon('shield', 14) ?><span>Validasi judul dan penulis tetap dijalankan oleh sistem.</span></div>
      <div class="detail-rule"><?= icon('image', 14) ?><span>Sampul disimpan ke S3 atau penyimpanan lokal sesuai konfigurasi.</span></div>
      <div class="detail-rule"><?= icon('book-open', 14) ?><span>PDF disimpan privat; admin dapat membacanya dan anggota hanya saat pinjaman aktif.</span></div>
      <div class="detail-rule"><?= icon('check-circle', 14) ?><span>Perubahan langsung tampil di katalog setelah disimpan.</span></div>
    </div>
  </div>
</form>

<?php page_footer();
