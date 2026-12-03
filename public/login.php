<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT id, password, role FROM users WHERE email = ?');
    $st->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        redirect(($u['role'] ?? '') === 'admin' ? '/admin/index.php' : '/');
    }
    flash('Email atau password salah.', 'err');
    redirect('/login.php');
}
page_header('Masuk', ['layout' => 'auth']);
?>
<div class="auth-card">
  <div class="auth-heading">
    <span class="auth-eyebrow--dark">Selamat datang kembali</span>
    <h1>Masuk ke akun Anda</h1>
    <p>Kelola peminjaman dan temukan koleksi berikutnya dari Pustaka Emas.</p>
  </div>

  <form class="auth-form" method="post">
    <?= csrf_field() ?>
    <div class="field field--required">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" required autocomplete="email" placeholder="nama@email.com" autofocus>
    </div>
    <div class="field field--required">
      <label for="password">Password</label>
      <div class="password-field">
        <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Tampilkan password" aria-pressed="false">
          <span class="eye-on"><?= icon('eye', 18) ?></span>
          <span class="eye-off"><?= icon('eye-off', 18) ?></span>
        </button>
      </div>
    </div>
    <button class="btn" type="submit"><?= icon('arrow-right', 16) ?> Masuk</button>
  </form>

  <p class="auth-switch">Belum punya akun? <a href="/register.php">Daftar anggota</a></p>
  <p class="auth-note"><?= icon('shield', 15) ?><span>Admin dan anggota menggunakan satu halaman login. Peran akun dikenali otomatis oleh sistem.</span></p>
</div>
<?php page_footer();
