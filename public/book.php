<?php
require __DIR__ . '/../src/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM books WHERE id = ?');
$st->execute([$id]);
$b = $st->fetch();
if (!$b) { http_response_code(404); page_header('Tidak ditemukan'); echo '<div class="empty-state"><span class="empty-icon">' . icon('book', 26) . '</span><h3>Buku tidak ditemukan</h3><p>Koleksi yang Anda cari mungkin sudah dipindahkan atau dihapus.</p><a class="btn btn--soft btn--sm" href="/#katalog">Kembali ke katalog</a></div>'; page_footer(); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = require_login();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $active = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE user_id = ? AND returned_at IS NULL');
        $active->execute([$u['id']]);
        $dup = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE user_id = ? AND book_id = ? AND returned_at IS NULL');
        $dup->execute([$u['id'], $id]);
        if ((int)$active->fetchColumn() >= 3) throw new RuntimeException('Batas maksimal 3 buku yang sedang dipinjam.');
        if ((int)$dup->fetchColumn() > 0) throw new RuntimeException('Anda sedang meminjam buku ini.');
        $dec = $pdo->prepare('UPDATE books SET stock = stock - 1 WHERE id = ? AND stock > 0');
        $dec->execute([$id]);
        if ($dec->rowCount() !== 1) throw new RuntimeException('Stok buku habis.');
        $pdo->prepare('INSERT INTO loans (user_id, book_id, borrowed_at, due_at) VALUES (?,?,?,?)')
            ->execute([$u['id'], $id, date('Y-m-d H:i:s'), date('Y-m-d H:i:s', strtotime('+7 days'))]);
        $pdo->commit();
        flash('Berhasil meminjam. Batas kembali 7 hari.');
    } catch (Throwable $ex) {
        $pdo->rollBack();
        flash($ex->getMessage(), 'err');
    }
    redirect('/book.php?id=' . $id);
}

$viewer = current_user();
$stock = (int)$b['stock'];
$lc = db()->prepare('SELECT COUNT(*) FROM loans WHERE book_id = ?');
$lc->execute([$id]);
$loanCount = (int)$lc->fetchColumn();

$isMine = false;
$canReadPdf = false;
if ($viewer) {
    $mine = db()->prepare('SELECT COUNT(*) FROM loans WHERE user_id = ? AND book_id = ? AND returned_at IS NULL');
    $mine->execute([$viewer['id'], $id]);
    $isMine = (int)$mine->fetchColumn() > 0;
    $canReadPdf = !empty($b['content_key']) && ($viewer['role'] === 'admin' || ($viewer['role'] === 'member' && $isMine));
}

$rel = db()->prepare('SELECT id, title, author, category, stock FROM books WHERE category = ? AND id <> ? ORDER BY title LIMIT 4');
$rel->execute([$b['category'], $id]);
$related = $rel->fetchAll();

page_header($b['title'], ['active' => 'catalog-books']);
?>
<nav class="breadcrumb" aria-label="Breadcrumb" style="margin:2px 0 18px">
  <a href="/">Beranda</a><span class="crumb-sep"><?= icon('chevron-right', 12) ?></span>
  <a href="/#katalog">Katalog</a><span class="crumb-sep"><?= icon('chevron-right', 12) ?></span>
  <span aria-current="page"><?= e($b['title']) ?></span>
</nav>

<div class="detail-grid">
  <div class="detail-cover-wrap">
    <div class="detail-cover">
      <img src="/cover.php?id=<?= (int)$b['id'] ?>" alt="Sampul <?= e($b['title']) ?>">
      <span class="detail-cover-badge badge <?= $stock > 0 ? 'badge--success' : 'badge--danger' ?>"><?= $stock > 0 ? 'Tersedia' : 'Stok habis' ?></span>
    </div>
    <div class="detail-side-card">
      <h3>Ketentuan Peminjaman</h3>
      <div class="detail-rule"><?= icon('book', 14) ?><span>Maksimal 3 buku aktif per anggota.</span></div>
      <div class="detail-rule"><?= icon('clock', 14) ?><span>Masa pinjam 7 hari sejak tanggal peminjaman.</span></div>
      <div class="detail-rule"><?= icon('check-circle', 14) ?><span>Kembalikan melalui halaman Pinjaman Saya.</span></div>
    </div>
  </div>

  <article class="detail-panel">
    <div class="detail-topline">
      <span class="badge badge--brand"><?= e($b['category']) ?></span>
      <?php if ($loanCount > 0): ?><span class="badge badge--neutral badge--plain"><?= icon('repeat', 12) ?> <?= $loanCount ?> peminjaman</span><?php endif; ?>
      <?php if ($isMine): ?><span class="badge badge--info">Sedang Anda pinjam</span><?php endif; ?>
    </div>

    <h1 class="detail-title"><?= e($b['title']) ?></h1>
    <p class="detail-author">oleh <strong><?= e($b['author']) ?></strong></p>

    <div class="detail-meta">
      <div class="detail-meta-item"><span>ISBN</span><strong><?= e($b['isbn'] ?: '-') ?></strong></div>
      <div class="detail-meta-item"><span>Kategori</span><strong><?= e($b['category']) ?></strong></div>
      <div class="detail-meta-item"><span>Stok tersedia</span><strong><?= $stock ?> eksemplar</strong></div>
      <div class="detail-meta-item"><span>Total dipinjam</span><strong><?= $loanCount ?> kali</strong></div>
    </div>

    <h2 class="detail-desc-title">Deskripsi</h2>
    <p class="detail-desc"><?= nl2br(e($b['description'] ?: 'Belum ada deskripsi.')) ?></p>

    <?php if ($canReadPdf): ?>
      <div class="borrow-actions" style="margin:18px 0">
        <a class="btn" href="#pdf-reader"><?= icon('book-open', 16) ?> Baca buku (PDF)</a>
      </div>
    <?php elseif ($viewer && $viewer['role'] === 'member' && !empty($b['content_key'])): ?>
      <p class="hint" style="margin:18px 0">PDF dapat dibaca selama Anda meminjam buku ini.</p>
    <?php endif; ?>

    <div class="borrow-card">
      <?php if ($stock <= 0): ?>
        <div class="borrow-info">
          <strong>Stok sedang habis.</strong>
          <span>Buku ini sedang dipinjam. Coba periksa kembali nanti atau jelajahi judul lain.</span>
        </div>
        <div class="borrow-actions">
          <button class="btn" type="button" disabled><?= icon('book', 16) ?> Stok habis</button>
          <a class="btn btn--ghost" href="/#katalog">Cari buku lain</a>
        </div>
      <?php elseif ($isMine): ?>
        <div class="borrow-info">
          <strong>Buku ini sedang Anda pinjam.</strong>
          <span>Pantau jatuh tempo dan lakukan pengembalian dari halaman pinjaman.</span>
        </div>
        <div class="borrow-actions">
          <a class="btn" href="/my-loans.php"><?= icon('repeat', 16) ?> Lihat Pinjaman Saya</a>
        </div>
      <?php elseif (!$viewer): ?>
        <div class="borrow-info">
          <strong>Masuk untuk meminjam buku ini.</strong>
          <span>Gunakan akun anggota atau admin yang sudah terdaftar.</span>
        </div>
        <div class="borrow-actions">
          <a class="btn" href="/login.php"><?= icon('user', 16) ?> Masuk</a>
          <a class="btn btn--ghost" href="/register.php">Daftar anggota</a>
        </div>
      <?php else: ?>
        <div class="borrow-info">
          <strong>Siap dipinjam.</strong>
          <span>Masa pinjam 7 hari. Pastikan Anda belum mencapai batas 3 buku aktif.</span>
        </div>
        <div class="borrow-actions">
          <form method="post"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('book-open', 16) ?> Pinjam buku ini</button></form>
          <a class="btn btn--ghost" href="/my-loans.php">Pinjaman Saya</a>
        </div>
      <?php endif; ?>
    </div>
  </article>
</div>

<?php if ($canReadPdf): ?>
<section class="pdf-reader" id="pdf-reader" aria-labelledby="pdf-reader-title">
  <div class="section-head">
    <div><h2 id="pdf-reader-title">Pratinjau isi buku</h2><p>PDF ditampilkan di halaman ini.</p></div>
  </div>
  <iframe
    class="pdf-reader-frame"
    src="/read-book.php?id=<?= (int)$b['id'] ?>#toolbar=0&navpanes=0&scrollbar=0"
    title="Pratinjau PDF <?= e($b['title']) ?>"
    loading="lazy"></iframe>
</section>
<?php endif; ?>

<?php if ($related): ?>
<section style="margin-top:32px" aria-labelledby="related-title">
  <div class="section-head">
    <div><h2 id="related-title">Buku Serupa</h2><p>Masih dalam kategori <?= e($b['category']) ?>.</p></div>
    <a class="section-link" href="/?cat=<?= e(urlencode($b['category'])) ?>#katalog">Lihat kategori <?= icon('arrow-right', 14) ?></a>
  </div>
  <div class="book-grid">
    <?php foreach ($related as $r): $rs = (int)$r['stock']; ?>
      <a class="book-card" href="/book.php?id=<?= (int)$r['id'] ?>">
        <span class="book-cover">
          <img src="/cover.php?id=<?= (int)$r['id'] ?>" alt="Sampul <?= e($r['title']) ?>" loading="lazy">
          <span class="book-badge <?= $rs <= 0 ? 'book-badge--out' : ($rs <= 1 ? 'book-badge--low' : '') ?>"><?= $rs > 0 ? 'Tersedia' : 'Habis' ?></span>
        </span>
        <span class="book-body">
          <span class="book-cat"><?= e($r['category']) ?></span>
          <span class="book-title"><?= e($r['title']) ?></span>
          <span class="book-author"><?= e($r['author']) ?></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php page_footer();
