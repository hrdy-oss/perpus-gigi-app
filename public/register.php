<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $passwordCharacterCount = preg_match_all('/./us', $pw, $passwordCharacters);
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $passwordCharacterCount === false || $passwordCharacterCount < 8) {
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
        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" aria-describedby="password-strength-hint">
        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Tampilkan password" aria-pressed="false">
          <span class="eye-on"><?= icon('eye', 18) ?></span>
          <span class="eye-off"><?= icon('eye-off', 18) ?></span>
        </button>
      </div>
      <div class="password-strength" data-password-strength>
        <div class="password-strength-heading">
          <span>Kekuatan password</span>
          <span class="password-strength-label" data-strength-label>Belum diisi</span>
        </div>
        <div class="password-blocks" role="img" aria-label="Kekuatan password: belum diisi" data-strength-blocks>
          <span class="password-block"></span><span class="password-block"></span><span class="password-block"></span><span class="password-block"></span><span class="password-block"></span>
        </div>
        <span class="hint" id="password-strength-hint">Minimal 8 karakter. Campurkan huruf, angka, dan simbol agar password lebih kuat:</span>
        <ul class="password-rules" aria-label="Syarat password">
          <li data-password-rule="length">8 karakter atau lebih</li>
          <li data-password-rule="lower">Huruf kecil</li>
          <li data-password-rule="upper">Huruf besar</li>
          <li data-password-rule="number">Angka</li>
          <li data-password-rule="symbol">Simbol</li>
        </ul>
      </div>
    </div>
    <button class="btn" type="submit"><?= icon('user', 16) ?> Daftar Anggota</button>
  </form>

  <p class="auth-switch">Sudah punya akun? <a href="/login.php">Masuk di sini</a></p>
  <p class="auth-note"><?= icon('shield', 15) ?><span>Akun baru otomatis terdaftar sebagai anggota. Akun admin dikelola melalui data pengguna yang sudah ada.</span></p>
</div>
<?php page_footer();
