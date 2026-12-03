<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
        flash('Isi nama, email valid, dan password minimal 8 karakter.', 'err');
        redirect('/register.php');
    }
    try {
        db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)')
            ->execute([$name, $email, password_hash($pw, PASSWORD_BCRYPT), 'member']);
        flash('Pendaftaran berhasil. Silakan masuk.');
        redirect('/login.php');
    } catch (PDOException $e) {
        flash('Email sudah terdaftar.', 'err');
        redirect('/register.php');
    }
}
page_header('Daftar', ['layout' => 'auth']);
?>
<div class="auth-card">
  <div class="auth-heading">
    <span class="auth-eyebrow--dark">Bergabung sebagai anggota</span>
    <h1>Buat akun baru</h1>
    <p>Daftar untuk mulai meminjam buku dan memantau seluruh aktivitas peminjaman.</p>
  </div>

  <form class="auth-form" method="post">
    <?= csrf_field() ?>
    <div class="field field--required">
      <label for="name">Nama</label>
      <input id="name" name="name" required maxlength="100" autocomplete="name" placeholder="Nama lengkap" autofocus>
    </div>
    <div class="field field--required">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" required autocomplete="email" placeholder="nama@email.com">
    </div>
    <div class="field field--required">
      <label for="password">Password</label>
      <div class="password-field">
        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Tampilkan password" aria-pressed="false">
          <span class="eye-on"><?= icon('eye', 18) ?></span>
          <span class="eye-off"><?= icon('eye-off', 18) ?></span>
        </button>
      </div>
      <span class="hint">Gunakan minimal 8 karakter agar akun Anda aman.</span>
    </div>
    <button class="btn" type="submit"><?= icon('user', 16) ?> Daftar Anggota</button>
  </form>

  <p class="auth-switch">Sudah punya akun? <a href="/login.php">Masuk di sini</a></p>
  <p class="auth-note"><?= icon('shield', 15) ?><span>Akun baru otomatis terdaftar sebagai anggota. Akun admin dikelola melalui data pengguna yang sudah ada.</span></p>
</div>
<?php page_footer();
