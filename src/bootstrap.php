<?php
declare(strict_types=1);

/* ---------- ENV ---------- */
function load_env(string $file): void
{
    if (!is_file($file) || !is_readable($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\"'");
        if (getenv($k) === false) putenv("$k=$v");
    }
}
function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

// Urutan: APP_ENV_FILE -> /etc/perpustakaan.env -> <root>/.env
load_env(getenv('APP_ENV_FILE') ?: '/etc/perpustakaan.env');
load_env(dirname(__DIR__) . '/.env');

date_default_timezone_set(env('APP_TZ', 'Asia/Jakarta'));
if (env('DEBUG_MODE', 'false') === 'true') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

/* ---------- DATABASE ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (env('DB_DRIVER', 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . env('DB_SQLITE_PATH', dirname(__DIR__) . '/database/local.sqlite'), null, null, $opt);
    } else {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_NAME', 'perpustakaan'));
        $opt[PDO::ATTR_TIMEOUT] = 5;
        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), $opt);
    }
    return $pdo;
}

/* ---------- SESSION (disimpan di DB agar aman di banyak instance / ALB) ---------- */
class DbSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false
    {
        $s = db()->prepare('SELECT data FROM sessions WHERE id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? (string)$r['data'] : '';
    }
    public function write(string $id, string $data): bool
    {
        try {
            db()->prepare('INSERT INTO sessions (id, data, updated_at) VALUES (?,?,?)')->execute([$id, $data, time()]);
        } catch (PDOException $e) {
            db()->prepare('UPDATE sessions SET data = ?, updated_at = ? WHERE id = ?')->execute([$data, time(), $id]);
        }
        return true;
    }
    public function destroy(string $id): bool
    {
        db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
        return true;
    }
    public function gc(int $max): int|false
    {
        return db()->prepare('DELETE FROM sessions WHERE updated_at < ?')->execute([time() - $max]) ? 1 : 0;
    }
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || defined('NO_SESSION')) return;
    if (env('SESSION_DRIVER', 'db') === 'db') {
        session_set_save_handler(new DbSessionHandler(), true);
    }
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'lifetime' => 0, 'path' => '/']);
    session_name('PERPUSSID');
    session_start();
}
start_session();

/* ---------- HELPERS ---------- */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi tidak valid (CSRF). Muat ulang halaman.');
    }
}

/* ---------- AUTH ---------- */
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['uid'])) return $u = null;
    $s = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $s->execute([$_SESSION['uid']]);
    return $u = ($s->fetch() ?: null);
}
function require_login(): array
{
    $u = current_user();
    if (!$u) { flash('Silakan login terlebih dahulu.', 'err'); redirect('/login.php'); }
    return $u;
}
function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Khusus admin.'); }
    return $u;
}

/* ---------- STORAGE (S3 / lokal) ---------- */
require_once __DIR__ . '/S3.php';
function s3(): ?S3
{
    static $c = false;
    if ($c !== false) return $c;
    if (!env('AWS_S3_BUCKET') || !env('AWS_ACCESS_KEY_ID')) return $c = null;
    return $c = new S3(
        (string)env('AWS_ACCESS_KEY_ID'), (string)env('AWS_SECRET_ACCESS_KEY'),
        env('AWS_SESSION_TOKEN'), env('AWS_REGION', 'ap-southeast-1'),
        (string)env('AWS_S3_BUCKET'), env('S3_ENDPOINT')
    );
}

/** Simpan cover; kembalikan nilai untuk kolom cover_key (s3:... / local:...). */
function store_cover(array $file): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload gagal (kode ' . $file['error'] . ').');
    if ($file['size'] > 2 * 1024 * 1024) throw new RuntimeException('Ukuran cover maksimal 2 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Cover harus JPG, PNG, atau WEBP.');
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if ($s3 = s3()) {
        $s3->put('covers/' . $name, file_get_contents($file['tmp_name']), $mime);
        return 's3:covers/' . $name;
    }
    $dir = __DIR__ . '/../public/uploads';
    if (!is_dir($dir) || !is_writable($dir)) throw new RuntimeException('Folder uploads tidak writable.');
    move_uploaded_file($file['tmp_name'], "$dir/$name");
    return 'local:' . $name;
}
function delete_cover(?string $key): void
{
    if (!$key) return;
    try {
        if (str_starts_with($key, 's3:') && ($s3 = s3())) $s3->delete(substr($key, 3));
        elseif (str_starts_with($key, 'local:')) @unlink(__DIR__ . '/../public/uploads/' . basename(substr($key, 6)));
    } catch (Throwable $e) { error_log('delete_cover: ' . $e->getMessage()); }
}

/** Simpan PDF buku secara privat; batas ukuran 50 MB. */
function store_book_pdf(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload PDF gagal (kode ' . (int)($file['error'] ?? -1) . ').');
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 50 * 1024 * 1024) {
        throw new RuntimeException('Ukuran PDF harus lebih dari 0 dan maksimal 50 MB.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp) || (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== 'application/pdf') {
        throw new RuntimeException('File harus berupa PDF yang valid.');
    }
    $handle = fopen($tmp, 'rb');
    $signature = $handle ? fread($handle, 5) : false;
    if ($handle) fclose($handle);
    if ($signature !== '%PDF-') throw new RuntimeException('File PDF tidak memiliki signature yang valid.');

    $name = bin2hex(random_bytes(16)) . '.pdf';
    if ($s3 = s3()) {
        $body = file_get_contents($tmp);
        if ($body === false) throw new RuntimeException('PDF tidak dapat dibaca.');
        $key = 's3:books/' . $name;
        $s3->put(substr($key, 3), $body, 'application/pdf');
        return ['key' => $key, 'size' => $size];
    }

    $dir = env('BOOK_STORAGE_DIR', dirname(__DIR__) . '/storage/books');
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder penyimpanan PDF tidak dapat dibuat.');
    }
    if (!is_writable($dir) || !move_uploaded_file($tmp, rtrim($dir, '/') . '/' . $name)) {
        throw new RuntimeException('PDF tidak dapat disimpan di server.');
    }
    return ['key' => 'local:' . $name, 'size' => $size];
}

function delete_book_pdf(?string $key): void
{
    if (!$key) return;
    try {
        if (str_starts_with($key, 's3:') && ($s3 = s3())) {
            $s3->delete(substr($key, 3));
        } elseif (str_starts_with($key, 'local:')) {
            $dir = env('BOOK_STORAGE_DIR', dirname(__DIR__) . '/storage/books');
            @unlink(rtrim($dir, '/') . '/' . basename(substr($key, 6)));
        }
    } catch (Throwable $e) { error_log('delete_book_pdf: ' . $e->getMessage()); }
}

/* ---------- INFO INSTANCE (untuk demo load balancer) ---------- */
function instance_id(): string
{
    static $id = null;
    if ($id !== null) return $id;
    $cache = sys_get_temp_dir() . '/perpus_instance_id';
    if (is_file($cache) && time() - filemtime($cache) < 3600) return $id = trim((string)file_get_contents($cache));
    $id = gethostname() ?: 'unknown';
    if (function_exists('curl_init')) {
        $ch = curl_init('http://169.254.169.254/latest/api/token');
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => 'PUT', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 1,
            CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_HTTPHEADER => ['X-aws-ec2-metadata-token-ttl-seconds: 60']]);
        $tok = curl_exec($ch); curl_close($ch);
        if ($tok) {
            $ch = curl_init('http://169.254.169.254/latest/meta-data/instance-id');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 1, CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_HTTPHEADER => ["X-aws-ec2-metadata-token: $tok"]]);
            $r = curl_exec($ch); curl_close($ch);
            if ($r && str_starts_with($r, 'i-')) $id = $r;
        }
    }
    @file_put_contents($cache, $id);
    return $id;
}

/* ---------- LAYOUT ---------- */
require_once __DIR__ . '/layout.php';
