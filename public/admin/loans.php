<?php
require __DIR__ . '/../../src/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    $pdo->beginTransaction();
    $l = $pdo->prepare('SELECT book_id FROM loans WHERE id = ? AND returned_at IS NULL');
    $l->execute([(int)$_POST['loan_id']]);
    if ($row = $l->fetch()) {
        $pdo->prepare('UPDATE loans SET returned_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int)$_POST['loan_id']]);
        $pdo->prepare('UPDATE books SET stock = stock + 1 WHERE id = ?')->execute([$row['book_id']]);
        flash('Pengembalian dicatat.');
    }
    $pdo->commit();
    redirect('/admin/loans.php');
}

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, ['active', 'late', 'returned'], true)) $status = '';

$where = []; $args = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR b.title LIKE ?)';
    $args[] = "%$q%"; $args[] = "%$q%"; $args[] = "%$q%";
}
if ($status === 'active') { $where[] = 'l.returned_at IS NULL'; }
if ($status === 'late') { $where[] = 'l.returned_at IS NULL AND l.due_at < ?'; $args[] = date('Y-m-d H:i:s'); }
if ($status === 'returned') { $where[] = 'l.returned_at IS NOT NULL'; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT l.*, b.id AS book_id, b.title, u.name, u.email
    FROM loans l JOIN books b ON b.id = l.book_id JOIN users u ON u.id = l.user_id
    $sqlWhere ORDER BY l.id DESC LIMIT 200");
$st->execute($args);
$loans = $st->fetchAll();

$ls = db()->prepare('SELECT COUNT(*) AS total,
    SUM(CASE WHEN returned_at IS NULL THEN 1 ELSE 0 END) AS active,
    SUM(CASE WHEN returned_at IS NULL AND due_at < ? THEN 1 ELSE 0 END) AS overdue,
    SUM(CASE WHEN returned_at IS NOT NULL THEN 1 ELSE 0 END) AS returned
    FROM loans');
$ls->execute([date('Y-m-d H:i:s')]);
$loanStats = $ls->fetch() ?: ['total' => 0, 'active' => 0, 'overdue' => 0, 'returned' => 0];

page_header('Semua Pinjaman', ['active' => 'admin-loans']);
page_heading('Semua Pinjaman', 'Pantau transaksi anggota dan catat pengembalian buku.', '<a class="btn btn--ghost btn--sm" href="/admin/books.php">' . icon('library', 15) . ' Kelola Buku</a>', [['Dashboard Admin', '/admin/index.php'], ['Semua Pinjaman', '']]);
?>

<div class="stat-grid">
  <div class="stat-card">
    <span class="stat-icon"><?= icon('repeat', 21) ?></span>
    <div><div class="stat-value"><?= (int)$loanStats['total'] ?></div><div class="stat-label">Total Transaksi</div><div class="stat-hint">Seluruh riwayat</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--green"><?= icon('book-open', 21) ?></span>
    <div><div class="stat-value"><?= (int)$loanStats['active'] ?></div><div class="stat-label">Sedang Dipinjam</div><div class="stat-hint">Belum dikembalikan</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--red"><?= icon('alert-circle', 21) ?></span>
    <div><div class="stat-value"><?= (int)$loanStats['overdue'] ?></div><div class="stat-label">Terlambat</div><div class="stat-hint">Lewat jatuh tempo</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--blue"><?= icon('check-circle', 21) ?></span>
    <div><div class="stat-value"><?= (int)$loanStats['returned'] ?></div><div class="stat-label">Dikembalikan</div><div class="stat-hint">Transaksi selesai</div></div>
  </div>
</div>

<form class="filter-bar" method="get" action="/admin/loans.php" role="search">
  <div class="filter-search">
    <?= icon('search', 17) ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari anggota, email, atau judul buku..." aria-label="Cari pinjaman">
  </div>
  <select name="status" aria-label="Filter status">
    <option value="">Semua status</option>
    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Sedang dipinjam</option>
    <option value="late" <?= $status === 'late' ? 'selected' : '' ?>>Terlambat</option>
    <option value="returned" <?= $status === 'returned' ? 'selected' : '' ?>>Dikembalikan</option>
  </select>
  <button class="btn btn--sm" type="submit"><?= icon('sliders', 15) ?> Terapkan</button>
  <?php if ($q !== '' || $status !== ''): ?><a class="btn btn--ghost btn--sm" href="/admin/loans.php">Reset</a><?php endif; ?>
</form>

<?php if (!$loans): ?>
  <div class="empty-state">
    <span class="empty-icon"><?= icon('inbox', 27) ?></span>
    <h3>Tidak ada transaksi</h3>
    <p><?= $q !== '' || $status !== '' ? 'Tidak ada pinjaman yang cocok dengan pencarian atau filter saat ini.' : 'Belum ada transaksi peminjaman yang tercatat.' ?></p>
    <?php if ($q !== '' || $status !== ''): ?><a class="btn btn--soft btn--sm" href="/admin/loans.php">Reset filter</a><?php endif; ?>
  </div>
<?php else: ?>
  <div class="table-card">
    <div class="table-wrap">
      <table class="data-table responsive-table">
        <thead><tr><th>Anggota</th><th>Buku</th><th>Dipinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($loans as $l):
            $late = !$l['returned_at'] && strtotime($l['due_at']) < time();
        ?>
          <tr>
            <td data-label="Anggota">
              <div class="member-cell">
                <span class="avatar avatar--<?= avatar_tone($l['name'] . $l['email']) ?>"><?= e(initials($l['name'])) ?></span>
                <span class="member-meta"><strong><?= e($l['name']) ?></strong><span><?= e($l['email']) ?></span></span>
              </div>
            </td>
            <td data-label="Buku">
              <div class="table-book">
                <img class="table-thumb" src="/cover.php?id=<?= (int)$l['book_id'] ?>" alt="" loading="lazy">
                <div><div class="table-title"><a href="/book.php?id=<?= (int)$l['book_id'] ?>"><?= e($l['title']) ?></a></div></div>
              </div>
            </td>
            <td data-label="Dipinjam"><strong><?= e(date('d M Y', strtotime($l['borrowed_at']))) ?></strong></td>
            <td data-label="Jatuh Tempo"><strong><?= e(date('d M Y', strtotime($l['due_at']))) ?></strong></td>
            <td data-label="Status">
              <?php if ($l['returned_at']): ?>
                <span class="badge badge--success">Dikembalikan</span>
              <?php elseif ($late): ?>
                <span class="badge badge--danger">Terlambat</span>
              <?php else: ?>
                <span class="badge badge--purple">Dipinjam</span>
              <?php endif; ?>
            </td>
            <td data-label="Aksi">
              <div class="cell-actions">
                <?php if (!$l['returned_at']): ?>
                  <form method="post" data-confirm="Catat pengembalian “<?= e($l['title']) ?>” oleh <?= e($l['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="loan_id" value="<?= (int)$l['id'] ?>"><button class="btn btn--soft btn--sm" type="submit"><?= icon('check-circle', 14) ?> Tandai kembali</button></form>
                <?php else: ?>
                  <span class="badge badge--neutral badge--plain">Selesai</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php page_footer();
