<?php
require __DIR__ . '/../src/bootstrap.php';

$user = current_user();
if (!$user) {
    flash('Silakan login untuk membaca buku.', 'err');
    redirect('/login.php');
}
if (!in_array($user['role'], ['admin', 'member'], true)) {
    http_response_code(403);
    exit('Akun ini tidak memiliki izin untuk membaca PDF.');
}

$id = (int)($_GET['id'] ?? 0);
if ($user['role'] === 'member') {
    $loan = db()->prepare('SELECT 1 FROM loans WHERE book_id = ? AND user_id = ? AND returned_at IS NULL LIMIT 1');
    $loan->execute([$id, $user['id']]);
    if (!$loan->fetchColumn()) {
        http_response_code(403);
        exit('Anda harus sedang meminjam buku ini untuk membacanya.');
    }
}

$book = db()->prepare('SELECT content_key FROM books WHERE id = ? AND content_key IS NOT NULL');
$book->execute([$id]);
$key = $book->fetchColumn();
if (!$key) {
    http_response_code(404);
    exit('PDF buku tidak tersedia.');
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Cache-Control: private, no-store, max-age=0');
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="book-' . $id . '.pdf"');
header('X-Content-Type-Options: nosniff');

if (str_starts_with((string)$key, 's3:')) {
    $client = s3();
    if (!$client) {
        http_response_code(503);
        exit('Penyimpanan PDF tidak tersedia.');
    }
    try {
        $result = $client->get(substr((string)$key, 3), $_SERVER['HTTP_RANGE'] ?? null);
    } catch (Throwable $e) {
        error_log('read-book S3: ' . $e->getMessage());
        http_response_code(502);
        exit('PDF tidak dapat dibaca dari penyimpanan.');
    }
    if ($result['status'] === 416) {
        if (isset($result['headers']['content-range'])) header('Content-Range: ' . $result['headers']['content-range']);
        http_response_code(416);
        exit;
    }
    if (!in_array($result['status'], [200, 206], true)) {
        http_response_code(502);
        exit('PDF tidak dapat dibaca dari penyimpanan.');
    }
    http_response_code($result['status']);
    foreach (['accept-ranges' => 'Accept-Ranges', 'content-range' => 'Content-Range'] as $keyName => $headerName) {
        if (isset($result['headers'][$keyName])) header($headerName . ': ' . $result['headers'][$keyName]);
    }
    header('Content-Length: ' . strlen($result['body']));
    echo $result['body'];
    exit;
}

if (!str_starts_with((string)$key, 'local:')) {
    http_response_code(404);
    exit('PDF buku tidak tersedia.');
}
$dir = env('BOOK_STORAGE_DIR', dirname(__DIR__) . '/storage/books');
$path = rtrim($dir, '/') . '/' . basename(substr((string)$key, 6));
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('PDF buku tidak tersedia.');
}

$size = filesize($path);
$start = 0;
$end = $size - 1;
$range = $_SERVER['HTTP_RANGE'] ?? '';
if ($range !== '') {
    if (!preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $matches)) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    if ($matches[1] === '' && $matches[2] !== '') {
        $suffix = (int)$matches[2];
        $start = max(0, $size - $suffix);
    } else {
        $start = (int)$matches[1];
        if ($matches[2] !== '') $end = min($end, (int)$matches[2]);
    }
    if ($start > $end || $start >= $size) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}

header('Accept-Ranges: bytes');
header('Content-Length: ' . ($end - $start + 1));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
    $handle = fopen($path, 'rb');
    if ($handle !== false) {
        fseek($handle, $start);
        $remaining = $end - $start + 1;
        while ($remaining > 0 && !feof($handle)) {
            $chunk = fread($handle, min(8192, $remaining));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($handle);
    }
}
