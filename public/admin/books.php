<?php
require __DIR__ . '/../../src/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)$_POST['id'];
    $st = db()->prepare('SELECT cover_key, content_key FROM books WHERE id = ?');
    $st->execute([$id]);
    if ($book = $st->fetch()) {
        db()->prepare('DELETE FROM books WHERE id = ?')->execute([$id]);
        delete_cover($book['cover_key']);
        delete_book_pdf($book['content_key']);
        flash('Buku dihapus.');
    }
    redirect('/admin/books.php');
}

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 10;

$where = []; $args = [];
if ($q !== '') { $where[] = '(title LIKE ? OR author LIKE ? OR isbn LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($cat !== '') { $where[] = 'category = ?'; $args[] = $cat; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$cnt = db()->prepare("SELECT COUNT(*) FROM books $sqlWhere");
$cnt->execute($args);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) $page = $pages;

$st = db()->prepare("SELECT id, title, author, category, stock, cover_key FROM books $sqlWhere ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$books = $st->fetchAll();
$cats = db()->query('SELECT DISTINCT category FROM books ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$bookStats = db()->query('SELECT COUNT(*) AS total, COALESCE(SUM(stock), 0) AS copies,
    SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock,
    COUNT(DISTINCT category) AS categories FROM books')->fetch() ?: ['total' => 0, 'copies' => 0, 'out_of_stock' => 0, 'categories' => 0];

$pageHref = static function (int $p) use ($q, $cat): string {
    $params = ['q' => $q, 'cat' => $cat, 'p' => $p];
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

page_header('Kelola Buku', ['active' => 'admin-books']);
page_heading('Kelola Buku', 'Tambah, ubah, dan hapus koleksi. Data dan validasi tetap menggunakan alur aplikasi yang ada.', '<a class="btn btn--sm" href="/admin/book-form.php">' . icon('plus', 16) . ' Tambah Buku</a>', [['Dashboard Admin', '/admin/index.php'], ['Kelola Buku', '']]);
?>

<div class="stat-grid">
  <div class="stat-card">
    <span class="stat-icon"><?= icon('library', 21) ?></span>
    <div><div class="stat-value"><?= (int)$bookStats['total'] ?></div><div class="stat-label">Total Buku</div><div class="stat-hint">Judul dalam koleksi</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--blue"><?= icon('book-open', 21) ?></span>
    <div><div class="stat-value"><?= (int)$bookStats['copies'] ?></div><div class="stat-label">Total Eksemplar</div><div class="stat-hint">Seluruh stok buku</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--red"><?= icon('alert-circle', 21) ?></span>
    <div><div class="stat-value"><?= (int)$bookStats['out_of_stock'] ?></div><div class="stat-label">Stok Habis</div><div class="stat-hint">Perlu penambahan stok</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--green"><?= icon('grid', 21) ?></span>
    <div><div class="stat-value"><?= (int)$bookStats['categories'] ?></div><div class="stat-label">Kategori</div><div class="stat-hint">Ragam koleksi</div></div>
  </div>
</div>

<form class="filter-bar" method="get" action="/admin/books.php" role="search">
  <div class="filter-search">
    <?= icon('search', 17) ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, atau ISBN..." aria-label="Cari buku">
  </div>
  <select name="cat" aria-label="Filter kategori">
    <option value="">Semua kategori</option>
    <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn--sm" type="submit"><?= icon('sliders', 15) ?> Terapkan</button>
  <?php if ($q !== '' || $cat !== ''): ?><a class="btn btn--ghost btn--sm" href="/admin/books.php">Reset</a><?php endif; ?>
</form>

<?php if (!$books): ?>
  <div class="empty-state">
    <span class="empty-icon"><?= icon('inbox', 27) ?></span>
    <h3>Buku tidak ditemukan</h3>
    <p><?= $q !== '' || $cat !== '' ? 'Tidak ada buku yang cocok dengan pencarian atau filter saat ini.' : 'Belum ada buku dalam koleksi. Tambahkan buku pertama untuk memulai.' ?></p>
    <?php if ($q !== '' || $cat !== ''): ?>
      <a class="btn btn--soft btn--sm" href="/admin/books.php">Reset filter</a>
    <?php else: ?>
      <a class="btn btn--sm" href="/admin/book-form.php"><?= icon('plus', 15) ?> Tambah Buku</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="table-card">
    <div class="table-wrap">
      <table class="data-table responsive-table">
        <thead><tr><th>Buku</th><th>Kategori</th><th>Stok</th><th>Penyimpanan</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($books as $b): $stock = (int)$b['stock']; $storage = $b['cover_key'] ? (str_starts_with($b['cover_key'], 's3:') ? 'S3' : 'Lokal') : '—'; ?>
          <tr>
            <td data-label="Buku">
              <div class="table-book">
                <img class="table-thumb" src="/cover.php?id=<?= (int)$b['id'] ?>" alt="" loading="lazy">
                <div>
                  <div class="table-title"><a href="/book.php?id=<?= (int)$b['id'] ?>"><?= e($b['title']) ?></a></div>
                  <div class="table-sub"><?= e($b['author']) ?></div>
                </div>
              </div>
            </td>
            <td data-label="Kategori"><span class="badge badge--brand"><?= e($b['category']) ?></span></td>
            <td data-label="Stok">
              <span class="badge <?= $stock <= 0 ? 'badge--danger' : ($stock <= 1 ? 'badge--warning' : 'badge--success') ?>"><?= $stock <= 0 ? 'Habis' : 'Stok ' . $stock ?></span>
            </td>
            <td data-label="Penyimpanan"><span class="badge badge--neutral badge--plain"><?= e($storage) ?></span></td>
            <td data-label="Aksi">
              <div class="cell-actions">
                <a class="btn btn--soft btn--sm" href="/admin/book-form.php?id=<?= (int)$b['id'] ?>"><?= icon('pencil', 14) ?> Ubah</a>
                <form method="post" data-confirm="Hapus buku “<?= e($b['title']) ?>” dari koleksi? Tindakan ini tidak dapat dibatalkan."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn--danger btn--sm" type="submit"><?= icon('trash', 14) ?> Hapus</button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Navigasi halaman buku">
      <a class="page-link <?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e($pageHref(max(1, $page - 1))) ?>" aria-label="Halaman sebelumnya"><?= icon('chevron-left', 15) ?></a>
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="page-link <?= $i === $page ? 'is-active' : '' ?>" href="<?= e($pageHref($i)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
      <?php endfor; ?>
      <a class="page-link <?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= e($pageHref(min($pages, $page + 1))) ?>" aria-label="Halaman berikutnya"><?= icon('chevron-right', 15) ?></a>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<?php page_footer();
