<?php
require __DIR__ . '/../src/bootstrap.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    $pdo->beginTransaction();
    $l = $pdo->prepare('SELECT book_id FROM loans WHERE id = ? AND user_id = ? AND returned_at IS NULL');
    $l->execute([(int)$_POST['loan_id'], $u['id']]);
    if ($row = $l->fetch()) {
        $pdo->prepare('UPDATE loans SET returned_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int)$_POST['loan_id']]);
        $pdo->prepare('UPDATE books SET stock = stock + 1 WHERE id = ?')->execute([$row['book_id']]);
        flash('Buku berhasil dikembalikan.');
    }
    $pdo->commit();
    redirect('/my-loans.php');
}

$st = db()->prepare('SELECT l.*, b.id AS book_id, b.title, b.author, b.content_key FROM loans l JOIN books b ON b.id = l.book_id WHERE l.user_id = ? ORDER BY l.id DESC');
$st->execute([$u['id']]);
$loans = $st->fetchAll();

$counts = ['active' => 0, 'late' => 0, 'returned' => 0, 'soon' => 0];
foreach ($loans as $loan) {
    if ($loan['returned_at']) { $counts['returned']++; continue; }
    if (strtotime($loan['due_at']) < time()) { $counts['late']++; $counts['active']++; continue; }
    $counts['active']++;
    if (strtotime($loan['due_at']) <= strtotime('+3 days')) $counts['soon']++;
}

page_header('Pinjaman Saya', ['active' => 'loans']);
page_heading('Pinjaman Saya', 'Pantau buku yang sedang dipinjam, jatuh tempo, dan riwayat pengembalian.', '<a class="btn btn--ghost btn--sm" href="/#katalog">' . icon('book-open', 15) . ' Jelajahi Katalog</a>', [['Beranda', '/'], ['Pinjaman Saya', '']]);
?>

<div class="stat-grid">
  <div class="stat-card">
    <span class="stat-icon"><?= icon('book-open', 21) ?></span>
    <div><div class="stat-value"><?= $counts['active'] ?></div><div class="stat-label">Sedang Dipinjam</div><div class="stat-hint">Batas maksimal 3 buku</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--orange"><?= icon('clock', 21) ?></span>
    <div><div class="stat-value"><?= $counts['soon'] ?></div><div class="stat-label">Jatuh Tempo Dekat</div><div class="stat-hint">Dalam 3 hari ke depan</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--red"><?= icon('alert-circle', 21) ?></span>
    <div><div class="stat-value"><?= $counts['late'] ?></div><div class="stat-label">Terlambat</div><div class="stat-hint">Segera kembalikan</div></div>
  </div>
  <div class="stat-card">
    <span class="stat-icon stat-icon--green"><?= icon('check-circle', 21) ?></span>
    <div><div class="stat-value"><?= $counts['returned'] ?></div><div class="stat-label">Dikembalikan</div><div class="stat-hint">Total riwayat selesai</div></div>
  </div>
</div>

<?php if (!$loans): ?>
  <div class="empty-state">
    <span class="empty-icon"><?= icon('inbox', 27) ?></span>
    <h3>Belum ada peminjaman</h3>
    <p>Mulai jelajahi katalog dan pinjam buku pertamamu. Maksimal 3 buku aktif dengan masa pinjam 7 hari.</p>
    <a class="btn btn--sm" href="/#katalog"><?= icon('search', 15) ?> Cari buku sekarang</a>
  </div>
<?php else: ?>
  <div class="loan-tabs" role="group" aria-label="Filter status pinjaman">
    <button type="button" class="loan-tab is-active" data-loan-filter="all" aria-pressed="true">Semua <span class="tab-count"><?= count($loans) ?></span></button>
    <button type="button" class="loan-tab" data-loan-filter="active" aria-pressed="false">Dipinjam <span class="tab-count"><?= $counts['active'] - $counts['late'] ?></span></button>
    <button type="button" class="loan-tab" data-loan-filter="late" aria-pressed="false">Terlambat <span class="tab-count"><?= $counts['late'] ?></span></button>
    <button type="button" class="loan-tab" data-loan-filter="returned" aria-pressed="false">Dikembalikan <span class="tab-count"><?= $counts['returned'] ?></span></button>
  </div>

  <div class="table-card">
    <div class="table-wrap">
      <table class="data-table responsive-table">
        <thead>
          <tr><th>Buku</th><th>Dipinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($loans as $l):
            $isReturned = (bool)$l['returned_at'];
            $dueTs = strtotime($l['due_at']);
            $isLate = !$isReturned && $dueTs < time();
            $days = (int)ceil(($dueTs - time()) / 86400);
            $status = $isReturned ? 'returned' : ($isLate ? 'late' : 'active');
        ?>
          <tr data-loan-row data-status="<?= $status ?>">
            <td data-label="Buku">
              <div class="table-book">
                <img class="table-thumb" src="/cover.php?id=<?= (int)$l['book_id'] ?>" alt="" loading="lazy">
                <div>
                  <div class="table-title"><a href="/book.php?id=<?= (int)$l['book_id'] ?>"><?= e($l['title']) ?></a></div>
                  <div class="table-sub"><?= e($l['author']) ?></div>
                </div>
              </div>
            </td>
            <td data-label="Dipinjam"><strong><?= e(date('d M Y', strtotime($l['borrowed_at']))) ?></strong></td>
            <td data-label="Jatuh Tempo">
              <div class="loan-due">
                <strong><?= e(date('d M Y', strtotime($l['due_at']))) ?></strong>
                <?php if ($isReturned): ?>
                  <span>Dikembalikan <?= e(date('d M Y', strtotime($l['returned_at']))) ?></span>
                <?php elseif ($isLate): ?>
                  <span class="is-late">Terlambat <?= max(1, abs($days)) ?> hari</span>
                <?php else: ?>
                  <span class="<?= $days <= 3 ? 'is-soon' : '' ?>"><?= max(0, $days) ?> hari lagi</span>
                <?php endif; ?>
              </div>
            </td>
            <td data-label="Status">
              <?php if ($isReturned): ?>
                <span class="badge badge--success">Dikembalikan</span>
              <?php elseif ($isLate): ?>
                <span class="badge badge--danger">Terlambat</span>
              <?php else: ?>
                <span class="badge badge--brand">Dipinjam</span>
              <?php endif; ?>
            </td>
            <td data-label="Aksi">
              <div class="cell-actions">
                <?php if (!$isReturned): ?>
                  <?php if (!empty($l['content_key'])): ?>
                    <a class="btn btn--soft btn--sm" href="/book.php?id=<?= (int)$l['book_id'] ?>#pdf-reader"><?= icon('book-open', 14) ?> Baca Buku</a>
                  <?php endif; ?>
                  <form method="post" data-confirm="Kembalikan buku “<?= e($l['title']) ?>” sekarang?"><?= csrf_field() ?><input type="hidden" name="loan_id" value="<?= (int)$l['id'] ?>"><button class="btn btn--soft btn--sm" type="submit"><?= icon('check-circle', 14) ?> Kembalikan</button></form>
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
  <div class="empty-state" data-loan-filter-empty hidden>
    <span class="empty-icon"><?= icon('inbox', 24) ?></span>
    <h3>Tidak ada pinjaman pada filter ini</h3>
    <p>Pilih filter lain untuk melihat riwayat peminjaman Anda.</p>
  </div>
<?php endif; ?>

<?php page_footer();
