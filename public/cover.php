<?php
define('NO_SESSION', true);
require __DIR__ . '/../src/bootstrap.php';

$st = db()->prepare('SELECT cover_key, title, author, category FROM books WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$book = $st->fetch();
$key = $book['cover_key'] ?? null;

if ($key && str_starts_with($key, 's3:') && ($s3 = s3())) {
    // Bucket tetap privat: arahkan ke URL bertanda tangan yang berlaku 5 menit.
    header('Cache-Control: private, max-age=240');
    redirect($s3->presign(substr($key, 3), 300));
}
if ($key && str_starts_with($key, 'local:')) {
    $f = __DIR__ . '/uploads/' . basename(substr($key, 6));
    if (is_file($f)) {
        header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($f));
        header('Cache-Control: public, max-age=3600');
        readfile($f);
        exit;
    }
}

/* Sampul dekoratif dari data buku (tanpa mengubah data atau menambah aset dummy). */
function cover_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}
function cover_cut(string $s, int $n): string
{
    return function_exists('mb_substr') ? mb_substr($s, 0, $n, 'UTF-8') : substr($s, 0, $n);
}
function cover_lines(string $text, int $maxChars, int $maxLines): array
{
    $text = trim((string)preg_replace('/\s+/u', ' ', $text));
    if ($text === '') return ['Tanpa Judul'];
    $words = preg_split('/\s+/u', $text) ?: [$text];
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if (cover_len($candidate) <= $maxChars) { $line = $candidate; continue; }
        if ($line !== '') $lines[] = $line;
        $line = $word;
        if (count($lines) >= $maxLines) break;
    }
    if ($line !== '' && count($lines) < $maxLines) $lines[] = $line;
    if (count($lines) > $maxLines) $lines = array_slice($lines, 0, $maxLines);
    if (count($lines) === $maxLines) {
        $last = $lines[$maxLines - 1];
        if (cover_len($last) >= $maxChars) $lines[$maxLines - 1] = cover_cut($last, max(1, $maxChars - 1)) . '…';
    }
    return $lines;
}

$title = (string)($book['title'] ?? 'Pustaka Emas');
$author = (string)($book['author'] ?? 'Koleksi Perpustakaan');
$category = (string)($book['category'] ?? 'Umum');
$id = (int)($_GET['id'] ?? 0);

$palettes = [
    ['#765300', '#B8860B'],
    ['#3f5c8e', '#7c9ac8'],
    ['#83495f', '#c18395'],
    ['#3c6754', '#7aa98f'],
    ['#76552f', '#b88c5b'],
    ['#6B4D0B', '#A87B16'],
];
$palette = $palettes[abs($id) % count($palettes)];

$titleLines = cover_lines($title, 18, 3);
$lineCount = count($titleLines);
$startY = $lineCount >= 3 ? 172 : ($lineCount === 2 ? 183 : 196);
$lineHeight = 27;

$esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
$safeTitle = $esc($title);
$safeAuthor = $esc(cover_len($author) > 30 ? cover_cut($author, 29) . '…' : $author);
$safeCategory = $esc(cover_len($category) > 22 ? cover_cut($category, 21) . '…' : $category);

header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=3600');

echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 400" role="img" aria-label="' . $safeTitle . '">';
echo '<title>' . $safeTitle . '</title>';
echo '<defs><linearGradient id="coverGradient" x1="0" y1="0" x2="1" y2="1">';
echo '<stop offset="0" stop-color="' . $palette[0] . '"/><stop offset="1" stop-color="' . $palette[1] . '"/>';
echo '</linearGradient></defs>';
echo '<rect width="300" height="400" fill="url(#coverGradient)"/>';
echo '<circle cx="255" cy="52" r="118" fill="#ffffff" opacity="0.075"/>';
echo '<circle cx="24" cy="360" r="132" fill="#ffffff" opacity="0.055"/>';
echo '<path d="M0 300 C70 265 145 330 300 272 L300 400 L0 400 Z" fill="#ffffff" opacity="0.045"/>';
echo '<rect x="18" y="18" width="264" height="364" rx="9" fill="none" stroke="#ffffff" stroke-opacity="0.16"/>';
echo '<text x="150" y="52" text-anchor="middle" fill="#ffffff" fill-opacity="0.62" font-family="Inter, Arial, sans-serif" font-size="8" font-weight="700" letter-spacing="3.2">PUSTAKA EMAS</text>';
echo '<g opacity="0.55"><circle cx="150" cy="92" r="23" fill="#ffffff" fill-opacity="0.08" stroke="#ffffff" stroke-opacity="0.3"/>';
echo '<g fill="none" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">';
echo '<path d="M150 82v19"/><path d="M139 99a1 1 0 0 1-1-1V86a1 1 0 0 1 1-1h4a6 6 0 0 1 6 6 6 6 0 0 1 6-6h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 4 4 4 0 0 0-4-4z" transform="translate(1 -2) scale(0.82) translate(31 19)"/>';
echo '</g></g>';
echo '<g fill="#ffffff" font-family="Plus Jakarta Sans, Inter, Arial, sans-serif" font-weight="700" text-anchor="middle">';
foreach ($titleLines as $i => $line) {
    echo '<text x="150" y="' . ($startY + ($i * $lineHeight)) . '" font-size="21" letter-spacing="-0.4">' . $esc($line) . '</text>';
}
echo '</g>';
$authorY = 332;
if ($lineCount >= 3) $authorY = 350;
echo '<line x1="112" y1="' . ($authorY - 24) . '" x2="188" y2="' . ($authorY - 24) . '" stroke="#ffffff" stroke-opacity="0.26" stroke-width="1"/>';
echo '<text x="150" y="' . $authorY . '" text-anchor="middle" fill="#ffffff" fill-opacity="0.85" font-family="Inter, Arial, sans-serif" font-size="10.5" font-weight="600">' . $safeAuthor . '</text>';
echo '<text x="150" y="' . ($authorY + 20) . '" text-anchor="middle" fill="#ffffff" fill-opacity="0.55" font-family="Inter, Arial, sans-serif" font-size="7.5" font-weight="700" letter-spacing="1.6">' . $safeCategory . '</text>';
echo '</svg>';
