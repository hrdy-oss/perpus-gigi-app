<?php
require __DIR__ . '/../../src/bootstrap.php';
$u = require_admin();

$bookStats = db()->query('SELECT COUNT(*) AS total, COALESCE(SUM(stock), 0) AS copies,
    SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock FROM books')->fetch() ?: ['total' => 0, 'copies' => 0, 'out_of_stock' => 0];
$memberCount = (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
$adminCount = (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

$ls = db()->prepare('SELECT COUNT(*) AS total,
    SUM(CASE WHEN returned_at IS NULL THEN 1 ELSE 0 END) AS active,
    SUM(CASE WHEN returned_at IS NULL AND due_at < ? THEN 1 ELSE 0 END) AS overdue,
    SUM(CASE WHEN returned_at IS NOT NULL THEN 1 ELSE 0 END) AS returned
    FROM loans');
$ls->execute([date('Y-m-d H:i:s')]);
$loanStats = $ls->fetch() ?: ['total' => 0, 'active' => 0, 'overdue' => 0, 'returned' => 0];

$recentLoans = db()->query('SELECT l.*, b.id AS book_id, b.title, u.name, u.email
    FROM loans l JOIN books b ON b.id = l.book_id JOIN users u ON u.id = l.user_id
    ORDER BY l.id DESC LIMIT 6')->fetchAll();
$lowStock = db()->query('SELECT id, title, author, stock FROM books WHERE stock <= 1 ORDER BY stock ASC, title ASC LIMIT 5')->fetchAll();
$topBooks = db()->query('SELECT b.id, b.title, b.author, COUNT(l.id) AS loan_count
    FROM books b LEFT JOIN loans l ON l.book_id = b.id
    GROUP BY b.id, b.title, b.author ORDER BY loan_count DESC, b.title ASC LIMIT 5')->fetchAll();
$catRows = db()->query('SELECT category, COUNT(*) AS total FROM books GROUP BY category ORDER BY total DESC, category ASC LIMIT 5')->fetchAll();
$catMax = 0;
foreach ($catRows as $c) $catMax = max($catMax, (int)$c['total']);

$firstName = preg_split('/\s+/u', trim($u['name']))[0] ?? $u['name'];

page_header('Dashboard Admin', ['active' => 'admin-dashboard']);
?>

<div class="admin-hero">
  <div>
    <span class="hero-eyebrow" style="margin-bottom:12px"><?= icon('grid', 13) ?> Ringkasan perpustakaan</span>
    <h1>Selamat datang, <?= e($firstName) ?>.</h1>
    <p>Pantau koleksi, anggota, dan aktivitas peminjaman per <?= e(date('d M Y')) ?>.</p>
  </div>
  <div class="admin-hero-actions">
    <a class="btn btn--sm" href="/admin/book-form.php"><?= icon('plus', 15) ?> Tambah Buku</a>
    <a class="btn btn--ghost btn--sm" href="/admin/loans.php"><?= icon('repeat', 15) ?> Semua Pinjaman</a>
  </div>
  <span class="admin-hero-icon" aria-hidden="true"><?= icon('library', 130) ?></span>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <span class="stat-icon"><?= icon('library', 21) ?></span>
    <div><div class="stat-value"><?= (int)$bookStats['total'] ?></div><div class="stat-label">Total Buku</div><div class="stat-hint"><?= (int)$bookStats['copies'] ?> total eksemplar</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--blue"><?= icon('users', 21) ?></span>
    <div><div class="stat-value"><?= $memberCount ?></div><div class="stat-label">Anggota</div><div class="stat-hint"><?= $adminCount ?> akun administrator</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--green"><?= icon('repeat', 21) ?></span>
    <div><div class="stat-value"><?= (int)$loanStats['active'] ?></div><div class="stat-label">Pinjaman Aktif</div><div class="stat-hint"><?= (int)$loanStats['total'] ?> total transaksi</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--red"><?= icon('alert-circle', 21) ?></span>
    <div><div class="stat-value"><?= (int)$loanStats['overdue'] ?></div><div class="stat-label">Terlambat</div><div class="stat-hint">Perlu ditindaklanjuti</div></div>
  </div>
</div>

<div class="admin-grid">
  <div class="admin-stack">
    <div class="table-card">
      <div class="card-head">
        <div><h2>Peminjaman Terbaru</h2><p>Enam transaksi terakhir di perpustakaan.</p></div>
        <a class="section-link" href="/admin/loans.php">Lihat semua <?= icon('arrow-right', 13) ?></a>
      </div>
      <div class="table-wrap">
        <table class="data-table responsive-table">
          <thead><tr><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (!$recentLoans): ?>
            <tr><td colspan="4" data-label="Info"><div class="rail-empty"><span class="rail-empty-icon"><?= icon('inbox', 19) ?></span><p>Belum ada transaksi peminjaman.</p></div></td></tr>
          <?php endif; ?>
          <?php foreach ($recentLoans as $l): $late = !$l['returned_at'] && strtotime($l['due_at']) < time(); ?>
            <tr>
              <td data-label="Anggota">
                <div class="member-cell">
                  <span class="avatar avatar--<?= avatar_tone($l['name'] . $l['email']) ?>"><?= e(initials($l['name'])) ?></span>
                  <span class="member-meta"><strong><?= e($l['name']) ?></strong><span><?= e($l['email']) ?></span></span>
                </div>
              </td>
              <td data-label="Buku"><div class="table-title"><a href="/book.php?id=<?= (int)$l['book_id'] ?>"><?= e($l['title']) ?></a></div></td>
              <td data-label="Jatuh Tempo"><strong><?= e(date('d M Y', strtotime($l['due_at']))) ?></strong></td>
              <td data-label="Status">
                <?php if ($l['returned_at']): ?><span class="badge badge--success">Dikembalikan</span>
                <?php elseif ($late): ?><span class="badge badge--danger">Terlambat</span>
                <?php else: ?><span class="badge badge--purple">Dipinjam</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div><h2>Buku Paling Dipinjam</h2><p>Berdasarkan jumlah transaksi saat ini.</p></div></div>
      <div class="card-body">
        <div class="mini-book-list">
          <?php foreach ($topBooks as $tb): ?>
            <a class="mini-book" href="/book.php?id=<?= (int)$tb['id'] ?>">
              <img src="/cover.php?id=<?= (int)$tb['id'] ?>" alt="" loading="lazy">
              <span class="mini-book-meta"><strong><?= e($tb['title']) ?></strong><span><?= e($tb['author']) ?></span></span>
              <span class="badge badge--purple badge--plain"><?= (int)$tb['loan_count'] ?>x</span>
            </a>
          <?php endforeach; ?>
          <?php if (!$topBooks): ?><p class="table-sub">Belum ada data buku.</p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="admin-stack">
    <div class="card">
      <div class="card-head"><div><h2>Stok Menipis</h2><p>Buku dengan stok 0–1.</p></div><a class="section-link" href="/admin/books.php">Kelola</a></div>
      <div class="card-body">
        <div class="mini-book-list">
          <?php foreach ($lowStock as $lb): ?>
            <a class="mini-book" href="/admin/book-form.php?id=<?= (int)$lb['id'] ?>">
              <img src="/cover.php?id=<?= (int)$lb['id'] ?>" alt="" loading="lazy">
              <span class="mini-book-meta"><strong><?= e($lb['title']) ?></strong><span><?= e($lb['author']) ?></span></span>
              <span class="badge <?= (int)$lb['stock'] <= 0 ? 'badge--danger' : 'badge--warning' ?>"><?= (int)$lb['stock'] <= 0 ? 'Habis' : 'Stok ' . (int)$lb['stock'] ?></span>
            </a>
          <?php endforeach; ?>
          <?php if (!$lowStock): ?><p class="table-sub">Semua buku memiliki stok yang cukup.</p><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div><h2>Kategori Koleksi</h2><p>Distribusi judul per kategori.</p></div></div>
      <div class="card-body">
        <div class="bar-list">
          <?php foreach ($catRows as $c): $pct = $catMax > 0 ? ((int)$c['total'] / $catMax) * 100 : 0; ?>
            <div class="bar-row">
              <span class="bar-label" title="<?= e($c['category']) ?>"><?= e($c['category']) ?></span>
              <span class="bar-track"><span class="bar-fill" style="width:<?= max(4, (int)round($pct)) ?>%"></span></span>
              <span class="bar-value"><?= (int)$c['total'] ?></span>
            </div>
          <?php endforeach; ?>
          <?php if (!$catRows): ?><p class="table-sub">Belum ada kategori.</p><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><div><h2>Aksi Cepat</h2><p>Pintasan pengelolaan.</p></div></div>
      <div class="card-body">
        <div class="quick-actions">
          <a class="quick-action" href="/admin/book-form.php"><span><?= icon('plus', 15) ?></span>Tambah Buku</a>
          <a class="quick-action" href="/admin/books.php"><span><?= icon('library', 15) ?></span>Kelola Buku</a>
          <a class="quick-action" href="/admin/loans.php"><span><?= icon('repeat', 15) ?></span>Pinjaman</a>
          <a class="quick-action" href="/#katalog"><span><?= icon('book-open', 15) ?></span>Katalog</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php page_footer();
