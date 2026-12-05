<?php
require __DIR__ . '/../src/bootstrap.php';

$u = current_user();
$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');
$sort = trim($_GET['sort'] ?? '');
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 12;

$sortKey = in_array($sort, ['newest', 'author', 'stock'], true) ? $sort : 'title';
$orderBy = match ($sortKey) {
    'newest' => 'id DESC',
    'author' => 'author ASC, title ASC',
    'stock' => 'stock DESC, title ASC',
    default => 'title ASC',
};

$where = []; $args = [];
if ($q !== '') { $where[] = '(title LIKE ? OR author LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($cat !== '') { $where[] = 'category = ?'; $args[] = $cat; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$cnt = db()->prepare("SELECT COUNT(*) FROM books $sqlWhere");
$cnt->execute($args);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) $page = $pages;

$st = db()->prepare("SELECT id, title, author, category, stock FROM books $sqlWhere ORDER BY $orderBy LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$books = $st->fetchAll();
$cats = db()->query('SELECT DISTINCT category FROM books ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

/* Data tampilan (read-only) untuk dashboard. Sumber tetap tabel aplikasi. */
$bookStats = db()->query('SELECT COUNT(*) AS total, COALESCE(SUM(stock), 0) AS copies, SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) AS available FROM books')->fetch() ?: ['total' => 0, 'copies' => 0, 'available' => 0];
$categoryRows = db()->query('SELECT category, COUNT(*) AS total FROM books GROUP BY category ORDER BY total DESC, category ASC')->fetchAll();
$globalActive = (int)db()->query('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL')->fetchColumn();
$heroBooks = db()->query('SELECT id, title, author FROM books ORDER BY stock DESC, id ASC LIMIT 3')->fetchAll();
$popular = db()->query('SELECT b.id, b.title, b.author, b.category, b.stock, COUNT(l.id) AS loan_count
    FROM books b LEFT JOIN loans l ON l.book_id = b.id
    GROUP BY b.id, b.title, b.author, b.category, b.stock
    ORDER BY loan_count DESC, b.id DESC LIMIT 3')->fetchAll();
$authors = db()->query('SELECT author, COUNT(*) AS book_count FROM books GROUP BY author ORDER BY book_count DESC, author ASC LIMIT 4')->fetchAll();

$myStats = ['active' => 0, 'overdue' => 0, 'total' => 0];
$activeLoans = [];
if ($u) {
    $ms = db()->prepare('SELECT COUNT(*) AS total,
        SUM(CASE WHEN returned_at IS NULL THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN returned_at IS NULL AND due_at < ? THEN 1 ELSE 0 END) AS overdue
        FROM loans WHERE user_id = ?');
    $ms->execute([date('Y-m-d H:i:s'), $u['id']]);
    $row = $ms->fetch() ?: [];
    $myStats = ['active' => (int)($row['active'] ?? 0), 'overdue' => (int)($row['overdue'] ?? 0), 'total' => (int)($row['total'] ?? 0)];

    $al = db()->prepare('SELECT l.id, l.due_at, b.id AS book_id, b.title, b.author
        FROM loans l JOIN books b ON b.id = l.book_id
        WHERE l.user_id = ? AND l.returned_at IS NULL ORDER BY l.due_at ASC LIMIT 3');
    $al->execute([$u['id']]);
    $activeLoans = $al->fetchAll();
}

$filtered = $q !== '' || $cat !== '' || $sort !== '' || $page > 1;

$pageHref = static function (int $p) use ($q, $cat, $sort): string {
    $params = ['q' => $q, 'cat' => $cat, 'sort' => $sort, 'p' => $p];
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params) . '#katalog';
};

page_header($filtered ? 'Katalog Buku' : 'Beranda', ['active' => $filtered ? 'catalog-books' : 'catalog', 'intro' => !$filtered]);
?>

<?php if (!$filtered): ?>
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-copy">
    <span class="hero-eyebrow" data-intro-hero-item style="--intro-index:0"><?= icon('sparkles', 14) ?> Perpustakaan digital</span>
    <h1 id="hero-title" data-intro-hero-item style="--intro-index:1">Temukan cerita berikutnya dari rak kami.</h1>
    <p data-intro-hero-item style="--intro-index:2">Jelajahi <?= (int)$bookStats['total'] ?> judul buku dan <?= (int)$bookStats['copies'] ?> eksemplar. Cari, pinjam, lalu kembali tepat waktu — semuanya dalam satu tempat.</p>
    <form class="hero-search" method="get" action="/" role="search" data-intro-hero-item style="--intro-index:3">
      <span class="search-icon"><?= icon('search', 18) ?></span>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, atau kata kunci..." aria-label="Cari buku">
      <button class="btn btn--light btn--sm" type="submit">Cari buku</button>
    </form>
    <?php if ($categoryRows): ?>
    <div class="hero-chips" data-intro-hero-item style="--intro-index:4">
      <span>Populer:</span>
      <?php foreach (array_slice($categoryRows, 0, 4) as $c): ?>
        <a class="hero-chip" href="/?cat=<?= e(urlencode($c['category'])) ?>#katalog"><?= e($c['category']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="hero-art" aria-hidden="true" data-intro-hero-item style="--intro-index:5">
    <span class="hero-art-glow"></span>
    <?php foreach ($heroBooks as $i => $hb): ?>
      <span class="hero-book hero-book--<?= $i + 1 ?>"><img src="/cover.php?id=<?= (int)$hb['id'] ?>" alt=""></span>
    <?php endforeach; ?>
    <span class="hero-float hero-float--1"><?= icon('library', 17) ?><span><strong><?= (int)$bookStats['available'] ?></strong><small>buku siap dipinjam</small></span></span>
    <span class="hero-float hero-float--2"><?= icon('clock', 17) ?><span><strong>7 hari</strong><small>masa pinjam</small></span></span>
  </div>
</section>

<div class="stat-grid">
  <?php
  $statCards = [
      ['library', '', (string)(int)$bookStats['total'], 'Judul Buku', (int)$bookStats['copies'] . ' total eksemplar'],
      ['book-open', 'green', (string)(int)$bookStats['available'], 'Buku Tersedia', 'Siap untuk dipinjam'],
      ['grid', 'blue', (string)count($categoryRows), 'Kategori', 'Ragam koleksi bacaan'],
      ['repeat', 'orange', (string)($u ? $myStats['active'] : $globalActive), $u ? 'Pinjaman Saya' : 'Sedang Dipinjam', $u ? ($myStats['overdue'] > 0 ? $myStats['overdue'] . ' terlambat' : 'Tidak ada keterlambatan') : 'Koleksi sedang berputar'],
  ];
  foreach ($statCards as $i => [$ic, $tone, $value, $label, $hint]): ?>
  <div class="stat-card" data-scroll-reveal style="--reveal-delay: <?= (int)($i * 65) ?>ms">
      <span class="stat-icon <?= $tone ? 'stat-icon--' . $tone : '' ?>"><?= icon($ic, 21) ?></span>
      <div>
        <div class="stat-value"><?= e($value) ?></div>
        <div class="stat-label"><?= e($label) ?></div>
        <div class="stat-hint"><?= e($hint) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="home-layout">
  <div class="home-main">
    <?php if ($popular): ?>
    <section aria-labelledby="popular-title">
      <div class="section-head" data-scroll-reveal>
        <div>
          <h2 id="popular-title">Buku Populer</h2>
          <p>Paling sering dipinjam oleh anggota.</p>
        </div>
        <a class="section-link" href="/?sort=stock#katalog">Jelajahi katalog <?= icon('arrow-right', 14) ?></a>
      </div>
      <div class="popular-list">
        <?php foreach ($popular as $i => $p): ?>
          <a class="popular-card" data-scroll-reveal style="--reveal-delay: <?= (int)($i * 70) ?>ms" href="/book.php?id=<?= (int)$p['id'] ?>">
            <img class="popular-cover" src="/cover.php?id=<?= (int)$p['id'] ?>" alt="Sampul <?= e($p['title']) ?>" loading="lazy">
            <div class="popular-body">
              <span class="book-cat"><?= e($p['category']) ?></span>
              <h3><?= e($p['title']) ?></h3>
              <p><?= e($p['author']) ?></p>
              <span class="popular-meta"><?= icon('repeat', 12) ?><?= (int)$p['loan_count'] > 0 ? (int)$p['loan_count'] . 'x dipinjam' : 'Siap dipinjam' ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="catalog-section" id="katalog" aria-labelledby="catalog-title">
      <div class="catalog-head" data-scroll-reveal>
        <div>
          <h2 id="catalog-title">Katalog Buku</h2>
          <p>Menampilkan <?= count($books) ?> dari <?= $total ?> buku<?= $q !== '' ? ' untuk “' . e($q) . '”' : '' ?>.</p>
        </div>
        <span class="result-count"><?= $total ?> buku</span>
      </div>

      <form class="filter-bar" data-scroll-reveal method="get" action="/#katalog" role="search">
        <div class="filter-search">
          <?= icon('search', 17) ?>
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau penulis..." aria-label="Cari judul atau penulis">
        </div>
        <select name="cat" aria-label="Filter kategori">
          <option value="">Semua kategori</option>
          <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select>
        <select name="sort" aria-label="Urutkan buku">
          <option value="" <?= $sortKey === 'title' ? 'selected' : '' ?>>Judul A–Z</option>
          <option value="newest" <?= $sortKey === 'newest' ? 'selected' : '' ?>>Terbaru</option>
          <option value="author" <?= $sortKey === 'author' ? 'selected' : '' ?>>Penulis A–Z</option>
          <option value="stock" <?= $sortKey === 'stock' ? 'selected' : '' ?>>Stok terbanyak</option>
        </select>
        <button class="btn btn--sm" type="submit"><?= icon('sliders', 15) ?> Terapkan</button>
        <?php if ($filtered): ?><a class="btn btn--ghost btn--sm" href="/#katalog">Reset</a><?php endif; ?>
      </form>

      <?php if (!$books): ?>
        <div class="empty-state" data-scroll-reveal>
          <span class="empty-icon"><?= icon('inbox', 26) ?></span>
          <h3>Buku tidak ditemukan</h3>
          <p>Coba kata kunci lain atau reset filter untuk melihat seluruh koleksi.</p>
          <a class="btn btn--soft btn--sm" href="/#katalog"><?= icon('arrow-left', 15) ?> Lihat semua buku</a>
        </div>
      <?php else: ?>
        <div class="book-grid">
          <?php foreach ($books as $i => $b): $stock = (int)$b['stock']; ?>
            <a class="book-card" data-scroll-reveal style="--reveal-delay: <?= (int)(($i % 4) * 55) ?>ms" href="/book.php?id=<?= (int)$b['id'] ?>">
              <span class="book-cover">
                <img src="/cover.php?id=<?= (int)$b['id'] ?>" alt="Sampul <?= e($b['title']) ?>" loading="lazy">
                <span class="book-badge <?= $stock <= 0 ? 'book-badge--out' : ($stock <= 1 ? 'book-badge--low' : '') ?>"><?= $stock > 0 ? ($stock <= 1 ? 'Stok terbatas' : 'Tersedia') : 'Habis' ?></span>
              </span>
              <span class="book-body">
                <span class="book-cat"><?= e($b['category']) ?></span>
                <span class="book-title"><?= e($b['title']) ?></span>
                <span class="book-author"><?= e($b['author']) ?></span>
                <span class="book-foot"><span class="book-stock <?= $stock <= 0 ? 'is-out' : '' ?>"><?= $stock > 0 ? 'Stok ' . $stock : 'Stok habis' ?></span><span class="section-link">Detail <?= icon('chevron-right', 13) ?></span></span>
              </span>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
          <nav class="pagination" data-scroll-reveal aria-label="Navigasi halaman katalog">
            <a class="page-link <?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e($pageHref(max(1, $page - 1))) ?>" aria-label="Halaman sebelumnya"><?= icon('chevron-left', 15) ?></a>
            <?php
            $start = max(1, $page - 2);
            $end = min($pages, $page + 2);
            if ($start > 1) {
                echo '<a class="page-link" href="' . e($pageHref(1)) . '">1</a>';
                if ($start > 2) echo '<span class="page-ellipsis">…</span>';
            }
            for ($i = $start; $i <= $end; $i++) {
                echo '<a class="page-link' . ($i === $page ? ' is-active' : '') . '" href="' . e($pageHref($i)) . '"' . ($i === $page ? ' aria-current="page"' : '') . '>' . $i . '</a>';
            }
            if ($end < $pages) {
                if ($end < $pages - 1) echo '<span class="page-ellipsis">…</span>';
                echo '<a class="page-link" href="' . e($pageHref($pages)) . '">' . $pages . '</a>';
            }
            ?>
            <a class="page-link <?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= e($pageHref(min($pages, $page + 1))) ?>" aria-label="Halaman berikutnya"><?= icon('chevron-right', 15) ?></a>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>

  <aside class="home-rail" aria-label="Informasi perpustakaan">
    <section class="rail-card" data-scroll-reveal>
      <div class="rail-head"><h3>Kategori</h3><span class="rail-icon"><?= icon('grid', 16) ?></span></div>
      <div class="category-list">
        <?php foreach (array_slice($categoryRows, 0, 5) as $c): ?>
          <a class="category-row" href="/?cat=<?= e(urlencode($c['category'])) ?>#katalog"><span class="category-dot"></span><?= e($c['category']) ?><span class="count"><?= (int)$c['total'] ?></span></a>
        <?php endforeach; ?>
        <?php if (!$categoryRows): ?><div class="rail-empty"><span class="rail-empty-icon"><?= icon('grid', 18) ?></span><p>Belum ada kategori.</p></div><?php endif; ?>
      </div>
    </section>

    <?php if ($authors): ?>
    <section class="rail-card" data-scroll-reveal>
      <div class="rail-head"><h3>Penulis Populer</h3><span class="rail-icon"><?= icon('user', 16) ?></span></div>
      <div class="author-list">
        <?php foreach ($authors as $a): ?>
          <a class="author-row" href="/?q=<?= e(urlencode($a['author'])) ?>#katalog">
            <span class="avatar avatar--<?= avatar_tone($a['author']) ?>"><?= e(initials($a['author'])) ?></span>
            <span class="author-meta"><strong><?= e($a['author']) ?></strong><span><?= (int)$a['book_count'] ?> buku</span></span>
            <span class="author-arrow"><?= icon('chevron-right', 15) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="rail-card" data-scroll-reveal>
      <div class="rail-head"><h3>Pinjaman Aktif</h3><span class="rail-icon"><?= icon('repeat', 16) ?></span></div>
      <?php if (!$u): ?>
        <div class="rail-empty">
          <span class="rail-empty-icon"><?= icon('user', 19) ?></span>
          <p>Masuk untuk meminjam buku dan memantau jatuh tempo.</p>
          <a class="btn btn--soft btn--sm" href="/login.php">Masuk</a>
        </div>
      <?php elseif (!$activeLoans): ?>
        <div class="rail-empty">
          <span class="rail-empty-icon"><?= icon('book-open', 19) ?></span>
          <p>Belum ada pinjaman aktif. Pilih buku favoritmu dari katalog.</p>
          <a class="btn btn--soft btn--sm" href="/#katalog">Cari buku</a>
        </div>
      <?php else: ?>
        <div class="active-loan-list">
          <?php foreach ($activeLoans as $al): $late = strtotime($al['due_at']) < time(); ?>
            <a class="active-loan" href="/book.php?id=<?= (int)$al['book_id'] ?>">
              <img src="/cover.php?id=<?= (int)$al['book_id'] ?>" alt="">
              <span class="active-loan-meta"><strong><?= e($al['title']) ?></strong><span>Jatuh tempo <span class="due <?= $late ? 'is-late' : '' ?>"><?= e(date('d M', strtotime($al['due_at']))) ?></span></span></span>
            </a>
          <?php endforeach; ?>
          <a class="section-link" href="/my-loans.php" style="margin-top:5px">Lihat semua pinjaman <?= icon('arrow-right', 13) ?></a>
        </div>
      <?php endif; ?>
    </section>

    <section class="rail-note" data-scroll-reveal>
      <h3>Aturan Peminjaman</h3>
      <p>Jaga koleksi tetap berputar untuk semua anggota.</p>
      <div class="rule-list">
        <div class="rule-item"><span><?= icon('book', 13) ?></span>Maksimal 3 buku aktif</div>
        <div class="rule-item"><span><?= icon('clock', 13) ?></span>Masa pinjam 7 hari</div>
        <div class="rule-item"><span><?= icon('check-circle', 13) ?></span>Kembalikan tepat waktu</div>
      </div>
    </section>
  </aside>
</div>

<?php else: ?>
  <?php
  $subtitle = $q !== '' ? 'Hasil pencarian untuk “' . $q . '”' : 'Jelajahi seluruh koleksi perpustakaan.';
  page_heading('Katalog Buku', $subtitle, '<a class="btn btn--ghost btn--sm" href="/">' . icon('arrow-left', 15) . ' Kembali ke beranda</a>', [['Beranda', '/'], ['Katalog Buku', '']]);
  ?>

  <form class="filter-bar" id="katalog" method="get" action="/#katalog" role="search">
    <div class="filter-search">
      <?= icon('search', 17) ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau penulis..." aria-label="Cari judul atau penulis">
    </div>
    <select name="cat" aria-label="Filter kategori">
      <option value="">Semua kategori</option>
      <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <select name="sort" aria-label="Urutkan buku">
      <option value="" <?= $sortKey === 'title' ? 'selected' : '' ?>>Judul A–Z</option>
      <option value="newest" <?= $sortKey === 'newest' ? 'selected' : '' ?>>Terbaru</option>
      <option value="author" <?= $sortKey === 'author' ? 'selected' : '' ?>>Penulis A–Z</option>
      <option value="stock" <?= $sortKey === 'stock' ? 'selected' : '' ?>>Stok terbanyak</option>
    </select>
    <button class="btn btn--sm" type="submit"><?= icon('sliders', 15) ?> Terapkan</button>
    <a class="btn btn--ghost btn--sm" href="/#katalog">Reset</a>
  </form>

  <div class="catalog-head">
    <p>Menampilkan <strong><?= count($books) ?></strong> dari <?= $total ?> buku.</p>
    <span class="result-count"><?= $total ?> hasil</span>
  </div>

  <?php if (!$books): ?>
    <div class="empty-state">
      <span class="empty-icon"><?= icon('inbox', 26) ?></span>
      <h3>Buku tidak ditemukan</h3>
      <p>Tidak ada buku yang cocok dengan pencarian atau filter saat ini.</p>
      <a class="btn btn--soft btn--sm" href="/#katalog"><?= icon('arrow-left', 15) ?> Lihat semua buku</a>
    </div>
  <?php else: ?>
    <div class="book-grid">
      <?php foreach ($books as $b): $stock = (int)$b['stock']; ?>
        <a class="book-card" href="/book.php?id=<?= (int)$b['id'] ?>">
          <span class="book-cover">
            <img src="/cover.php?id=<?= (int)$b['id'] ?>" alt="Sampul <?= e($b['title']) ?>" loading="lazy">
            <span class="book-badge <?= $stock <= 0 ? 'book-badge--out' : ($stock <= 1 ? 'book-badge--low' : '') ?>"><?= $stock > 0 ? ($stock <= 1 ? 'Stok terbatas' : 'Tersedia') : 'Habis' ?></span>
          </span>
          <span class="book-body">
            <span class="book-cat"><?= e($b['category']) ?></span>
            <span class="book-title"><?= e($b['title']) ?></span>
            <span class="book-author"><?= e($b['author']) ?></span>
            <span class="book-foot"><span class="book-stock <?= $stock <= 0 ? 'is-out' : '' ?>"><?= $stock > 0 ? 'Stok ' . $stock : 'Stok habis' ?></span><span class="section-link">Detail <?= icon('chevron-right', 13) ?></span></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="Navigasi halaman katalog">
        <a class="page-link <?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e($pageHref(max(1, $page - 1))) ?>" aria-label="Halaman sebelumnya"><?= icon('chevron-left', 15) ?></a>
        <?php
        $start = max(1, $page - 2);
        $end = min($pages, $page + 2);
        if ($start > 1) {
            echo '<a class="page-link" href="' . e($pageHref(1)) . '">1</a>';
            if ($start > 2) echo '<span class="page-ellipsis">…</span>';
        }
        for ($i = $start; $i <= $end; $i++) {
            echo '<a class="page-link' . ($i === $page ? ' is-active' : '') . '" href="' . e($pageHref($i)) . '"' . ($i === $page ? ' aria-current="page"' : '') . '>' . $i . '</a>';
        }
        if ($end < $pages) {
            if ($end < $pages - 1) echo '<span class="page-ellipsis">…</span>';
            echo '<a class="page-link" href="' . e($pageHref($pages)) . '">' . $pages . '</a>';
        }
        ?>
        <a class="page-link <?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= e($pageHref(min($pages, $page + 1))) ?>" aria-label="Halaman berikutnya"><?= icon('chevron-right', 15) ?></a>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

<?php page_footer();
