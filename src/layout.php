<?php
declare(strict_types=1);

/* =========================================================================
   PRESENTATION LAYER ONLY
   Semua helper di file ini hanya membentuk HTML/CSS/JS. Tidak ada perubahan
   pada database, autentikasi, session, endpoint, atau proses bisnis.
   ========================================================================= */

function icon(string $name, int $size = 20, string $class = ''): string
{
    static $paths = null;
    if ($paths === null) {
        $paths = [
            'home' => '<path d="M3 10.8 12 3l9 7.8"/><path d="M5.5 9.5V21h13V9.5"/><path d="M9.5 21v-6h5v6"/>',
            'book-open' => '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
            'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
            'library' => '<path d="m16 6 4 14"/><path d="M12 6v14"/><path d="M8 8v12"/><path d="M4 4v16"/>',
            'repeat' => '<path d="m17 2 4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'bell' => '<path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>',
            'menu' => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
            'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
            'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
            'chevrons-left' => '<path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/>',
            'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
            'pencil' => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
            'trash' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6"/><path d="M14 11v6"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'check-circle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
            'alert-circle' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
            'help-circle' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
            'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
            'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'arrow-left' => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
            'filter' => '<path d="M22 3H2l8 9.46V19l4 2v-8.54Z"/>',
            'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'eye-off' => '<path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 4.24A9.8 9.8 0 0 1 12 4c7 0 10 8 10 8a18.4 18.4 0 0 1-2.16 3.19"/><path d="M6.61 6.61A18.4 18.4 0 0 0 2 12s3 8 10 8a9.8 9.8 0 0 0 5.39-1.61"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
            'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
            'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
            'sparkles' => '<path d="m12 3 1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9Z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9Z"/>',
            'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M16 10h.01"/><path d="M8 14h.01"/><path d="M16 14h.01"/>',
            'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11Z"/>',
            'trending-up' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
            'sliders' => '<path d="M4 21v-7"/><path d="M4 10V3"/><path d="M12 21v-9"/><path d="M12 8V3"/><path d="M20 21v-5"/><path d="M20 12V3"/><path d="M1 14h6"/><path d="M9 8h6"/><path d="M17 16h6"/>',
        ];
    }
    $path = $paths[$name] ?? $paths['book'];
    return '<svg class="icon ' . e($class) . '" width="' . $size . '" height="' . $size
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $path . '</svg>';
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') return '?';
    $parts = preg_split('/\s+/u', $name) ?: [];
    if (count($parts) === 1) {
        return function_exists('mb_strtoupper')
            ? mb_strtoupper(mb_substr($parts[0], 0, 2))
            : strtoupper(substr($parts[0], 0, 2));
    }
    $a = function_exists('mb_substr') ? mb_substr($parts[0], 0, 1) : substr($parts[0], 0, 1);
    $b = function_exists('mb_substr') ? mb_substr($parts[count($parts) - 1], 0, 1) : substr($parts[count($parts) - 1], 0, 1);
    $s = $a . $b;
    return function_exists('mb_strtoupper') ? mb_strtoupper($s) : strtoupper($s);
}

function avatar_tone(string $seed): int
{
    return abs((int)crc32($seed)) % 6;
}

function page_route(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

function current_nav(): string
{
    $route = page_route();
    if ($route === '/admin/index.php') return 'admin-dashboard';
    if ($route === '/admin/books.php' || $route === '/admin/book-form.php') return 'admin-books';
    if ($route === '/admin/loans.php') return 'admin-loans';
    if ($route === '/my-loans.php') return 'loans';
    if ($route === '/book.php') return 'catalog-books';
    if ($route === '/' || $route === '/index.php') {
        return (isset($_GET['q']) || isset($_GET['cat']) || isset($_GET['sort']) || (int)($_GET['p'] ?? 1) > 1) ? 'catalog-books' : 'catalog';
    }
    return '';
}

function render_flash(?array $f): void
{
    if (!$f) return;
    $type = ($f[1] ?? 'ok') === 'err' ? 'err' : 'ok';
    $name = $type === 'err' ? 'alert-circle' : 'check-circle';
    echo '<div class="flash flash--' . $type . '" role="' . ($type === 'err' ? 'alert' : 'status') . '">';
    echo '<span class="flash-icon">' . icon($name, 20) . '</span>';
    echo '<span class="flash-text">' . e((string)($f[0] ?? '')) . '</span>';
    echo '<button type="button" class="flash-close" data-dismiss-flash aria-label="Tutup notifikasi">' . icon('x', 16) . '</button>';
    echo '</div>';
}

function page_heading(string $title, string $subtitle = '', string $actions = '', array $crumbs = []): void
{
    echo '<div class="page-head">';
    echo '<div class="page-head-copy">';
    if ($crumbs) {
        echo '<nav class="breadcrumb" aria-label="Breadcrumb">';
        $last = count($crumbs) - 1;
        foreach ($crumbs as $i => $crumb) {
            $label = e((string)($crumb[0] ?? ''));
            if (isset($crumb[1]) && $crumb[1] !== '') {
                echo '<a href="' . e((string)$crumb[1]) . '">' . $label . '</a>';
            } else {
                echo '<span aria-current="page">' . $label . '</span>';
            }
            if ($i < $last) echo '<span class="crumb-sep">' . icon('chevron-right', 12) . '</span>';
        }
        echo '</nav>';
    }
    echo '<h1>' . e($title) . '</h1>';
    if ($subtitle !== '') echo '<p>' . e($subtitle) . '</p>';
    echo '</div>';
    if ($actions !== '') echo '<div class="page-head-actions">' . $actions . '</div>';
    echo '</div>';
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'Administrator' : 'Anggota';
}

function page_header(string $title, array $opts = []): void
{
    $u = current_user();
    $f = flash();
    $layout = $opts['layout'] ?? 'app';
    $intro = $layout === 'app' && !empty($opts['intro']);
    $bodyClass = $opts['bodyClass'] ?? ($layout === 'auth' ? 'auth-body' : 'app-body');

    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<meta name="theme-color" content="#FCDC2A">';
    echo '<title>' . e($title) . ' · Pustaka Emas</title>';
    echo '<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="/assets/css/app.css">';
    echo '</head><body class="' . e($bodyClass) . '">';
    $GLOBALS['__page_layout'] = $layout;

    if ($layout === 'auth') {
        render_auth_shell($f);
        return;
    }

    if ($intro) {
        echo '<div class="intro-overlay" data-intro-overlay aria-hidden="true" hidden';
        echo ' data-initial-delay="150" data-stagger="140" data-line-duration="650"';
        echo ' data-underline-at="1400" data-underline-duration="700" data-exit-delay="1000" data-exit-duration="500">';
        echo '<div class="intro-glow" aria-hidden="true"></div>';
        echo '<div class="intro-content">';
        echo '<span class="intro-mark intro-line">' . icon('book-open', 24) . '</span>';
        echo '<span class="intro-eyebrow intro-line">Pustaka Emas · Perpustakaan Digital</span>';
        echo '<span class="intro-title intro-line">Temukan cerita</span>';
        echo '<span class="intro-title intro-line">di setiap halaman.</span>';
        echo '<span class="intro-subline intro-line">Jelajahi koleksi pilihan untuk dibaca dan dipinjam.</span>';
        echo '<span class="intro-underline" aria-hidden="true"></span>';
        echo '</div></div>';
    }

    $route = page_route();
    $active = current_nav();
    $isAdmin = $u && $u['role'] === 'admin';
    $searchValue = in_array($route, ['/', '/index.php'], true) ? (string)($_GET['q'] ?? '') : '';

    $mainNav = [
        ['key' => 'catalog', 'href' => '/', 'icon' => 'home', 'label' => 'Beranda'],
        ['key' => 'catalog-books', 'href' => '/#katalog', 'icon' => 'book', 'label' => 'Katalog Buku'],
    ];
    if ($u) $mainNav[] = ['key' => 'loans', 'href' => '/my-loans.php', 'icon' => 'repeat', 'label' => 'Pinjaman Saya'];

    echo '<a class="skip-link" href="#main-content" data-intro-nav>Lewati ke konten</a>';
    echo '<div class="app-shell">';

    /* ------------------------------ SIDEBAR ------------------------------ */
    echo '<aside class="sidebar" id="sidebar" data-sidebar data-intro-nav>';
    echo '<div class="sidebar-head">';
    echo '<a class="brand" href="/" aria-label="Pustaka Emas, beranda">';
    echo '<span class="brand-mark">' . icon('book-open', 22) . '</span>';
    echo '<span class="brand-text"><strong>Pustaka Emas</strong><small>Perpustakaan Digital</small></span>';
    echo '</a>';
    echo '<button type="button" class="icon-btn sidebar-collapse" data-sidebar-collapse aria-label="Ciutkan sidebar">' . icon('chevrons-left', 18) . '</button>';
    echo '<button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Tutup menu">' . icon('x', 19) . '</button>';
    echo '</div>';

    echo '<nav class="side-nav" aria-label="Navigasi utama">';
    echo '<p class="nav-label">Menu</p>';
    foreach ($mainNav as $item) {
        $on = $active === $item['key'];
        echo '<a class="side-link' . ($on ? ' is-active' : '') . '" href="' . e($item['href']) . '" title="' . e($item['label']) . '" aria-label="' . e($item['label']) . '"'
            . ($on ? ' aria-current="page"' : '') . '>' . icon($item['icon'], 20)
            . '<span>' . e($item['label']) . '</span></a>';
    }
    if ($isAdmin) {
        echo '<p class="nav-label">Administrasi</p>';
        $adminNav = [
            ['key' => 'admin-dashboard', 'href' => '/admin/index.php', 'icon' => 'grid', 'label' => 'Dashboard Admin'],
            ['key' => 'admin-books', 'href' => '/admin/books.php', 'icon' => 'library', 'label' => 'Kelola Buku'],
            ['key' => 'admin-loans', 'href' => '/admin/loans.php', 'icon' => 'repeat', 'label' => 'Semua Pinjaman'],
        ];
        foreach ($adminNav as $item) {
            $on = $active === $item['key'];
            echo '<a class="side-link' . ($on ? ' is-active' : '') . '" href="' . e($item['href']) . '" title="' . e($item['label']) . '" aria-label="' . e($item['label']) . '"'
                . ($on ? ' aria-current="page"' : '') . '>' . icon($item['icon'], 20)
                . '<span>' . e($item['label']) . '</span></a>';
        }
    }
    echo '</nav>';

    echo '<div class="sidebar-card">';
    echo '<span class="sidebar-card-icon">' . icon('sparkles', 19) . '</span>';
    echo '<strong>' . ($u ? 'Butuh bantuan?' : 'Mulai membaca hari ini') . '</strong>';
    echo '<p>' . ($u ? 'Maksimal 3 buku, 7 hari. Kembalikan tepat waktu agar koleksi tetap berputar.' : 'Masuk untuk meminjam buku dan memantau jatuh tempo dalam satu tempat.') . '</p>';
    if (!$u) echo '<a class="sidebar-card-link" href="/login.php">Masuk sekarang ' . icon('arrow-right', 14) . '</a>';
    echo '</div>';

    if ($u) {
        $tone = avatar_tone($u['name'] . $u['id']);
        echo '<div class="sidebar-user">';
        echo '<span class="avatar avatar--' . $tone . '">' . e(initials($u['name'])) . '</span>';
        echo '<span class="user-meta"><strong>' . e($u['name']) . '</strong><span>' . e(role_label($u['role'])) . '</span></span>';
        echo '<a class="icon-btn icon-btn--ghost" href="/logout.php" aria-label="Keluar" title="Keluar">' . icon('logout', 18) . '</a>';
        echo '</div>';
    } else {
        echo '<a class="sidebar-user sidebar-user--guest" href="/login.php">';
        echo '<span class="avatar avatar--guest">' . icon('user', 18) . '</span>';
        echo '<span class="user-meta"><strong>Tamu</strong><span>Masuk atau daftar</span></span>';
        echo '<span class="guest-arrow">' . icon('chevron-right', 16) . '</span>';
        echo '</a>';
    }
    echo '</aside>';

    echo '<div class="sidebar-overlay" data-sidebar-overlay aria-hidden="true"></div>';

    echo '<div class="app-main">';
    echo '<header class="topbar" data-intro-nav>';
    echo '<button type="button" class="icon-btn topbar-menu" data-sidebar-open aria-label="Buka menu">' . icon('menu', 20) . '</button>';
    echo '<div class="topbar-search"><form action="/" method="get" role="search" class="search-field">';
    echo icon('search', 18);
    echo '<input type="search" name="q" value="' . e($searchValue) . '" placeholder="Cari judul atau penulis..." aria-label="Cari judul atau penulis" data-global-search autocomplete="off">';
    echo '<kbd>/</kbd></form></div>';

    echo '<div class="topbar-actions">';
    $bellHref = !$u ? '/login.php' : ($isAdmin ? '/admin/loans.php' : '/my-loans.php');
    echo '<a class="icon-btn topbar-bell" href="' . e($bellHref) . '" aria-label="Lihat peminjaman" title="Peminjaman">' . icon('bell', 19) . '</a>';

    if ($u) {
        $tone = avatar_tone($u['name'] . $u['id']);
        echo '<div class="dropdown" data-dropdown-root>';
        echo '<button type="button" class="profile-btn" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">';
        echo '<span class="avatar avatar--' . $tone . '">' . e(initials($u['name'])) . '</span>';
        echo '<span class="profile-meta"><strong>' . e($u['name']) . '</strong><span>' . e(role_label($u['role'])) . '</span></span>';
        echo icon('chevron-down', 16, 'profile-chevron');
        echo '</button>';
        echo '<div class="dropdown-menu" data-dropdown-menu role="menu">';
        echo '<div class="dropdown-head"><strong>' . e($u['name']) . '</strong><span>' . e($u['email']) . '</span></div>';
        echo '<a class="dropdown-item" href="/my-loans.php" role="menuitem">' . icon('repeat', 17) . 'Pinjaman Saya</a>';
        if ($isAdmin) {
            echo '<a class="dropdown-item" href="/admin/index.php" role="menuitem">' . icon('grid', 17) . 'Dashboard Admin</a>';
            echo '<a class="dropdown-item" href="/admin/books.php" role="menuitem">' . icon('library', 17) . 'Kelola Buku</a>';
            echo '<a class="dropdown-item" href="/admin/loans.php" role="menuitem">' . icon('repeat', 17) . 'Semua Pinjaman</a>';
        }
        echo '<div class="dropdown-sep"></div>';
        echo '<a class="dropdown-item dropdown-item--danger" href="/logout.php" role="menuitem">' . icon('logout', 17) . 'Keluar</a>';
        echo '</div></div>';
    } else {
        echo '<a class="btn btn--ghost btn--sm topbar-login" href="/login.php">Masuk</a>';
        echo '<a class="btn btn--sm topbar-register" href="/register.php">Daftar</a>';
    }
    echo '</div></header>';

    echo '<main class="content" id="main-content">';
    render_flash($f);
}

function render_auth_shell(?array $f): void
{
    $GLOBALS['__page_layout'] = 'auth';
    echo '<a class="skip-link" href="#auth-main">Lewati ke formulir</a>';
    echo '<div class="auth-shell">';
    echo '<aside class="auth-aside">';
    echo '<div class="auth-orbs" aria-hidden="true"><span></span><span></span><span></span></div>';
    echo '<div class="auth-aside-top">';
    echo '<a class="brand brand--light" href="/">';
    echo '<span class="brand-mark brand-mark--light">' . icon('book-open', 22) . '</span>';
    echo '<span class="brand-text"><strong>Pustaka Emas</strong><small>Perpustakaan Digital</small></span>';
    echo '</a>';
    echo '</div>';
    echo '<div class="auth-aside-body">';
    echo '<span class="auth-eyebrow">Ruang baca digital</span>';
    echo '<h2>Temukan buku, pinjam, dan kembali tanpa ribet.</h2>';
    echo '<p>Satu akun untuk menjelajahi katalog, mengelola pinjaman, dan mengakses panel perpustakaan.</p>';
    echo '<ul class="auth-features">';
    echo '<li><span>' . icon('book-open', 19) . '</span><div><strong>Katalog yang mudah ditelusuri</strong><small>Cari berdasarkan judul, penulis, atau kategori.</small></div></li>';
    echo '<li><span>' . icon('repeat', 19) . '</span><div><strong>Pinjam hingga 3 buku</strong><small>Masa pinjam 7 hari dengan status yang jelas.</small></div></li>';
    echo '<li><span>' . icon('shield', 19) . '</span><div><strong>Aman untuk anggota dan admin</strong><small>Peran akun dikenali otomatis oleh sistem.</small></div></li>';
    echo '</ul>';
    echo '</div>';
    echo '<div class="auth-aside-bottom">';
    echo '<div class="auth-quote">' . icon('sparkles', 18) . '<p>“Membaca adalah jendela dunia.”</p><span>Pustaka Emas</span></div>';
    echo '</div>';
    echo '</aside>';
    echo '<main class="auth-main" id="auth-main">';
    echo '<div class="auth-panel">';
    echo '<a class="auth-mobile-brand" href="/"><span class="brand-mark">' . icon('book-open', 20) . '</span><strong>Pustaka Emas</strong></a>';
    render_flash($f);
}

function page_footer(array $opts = []): void
{
    $layout = $GLOBALS['__page_layout'] ?? 'app';
    if ($layout === 'auth') {
        echo '</div></main></div>';
        echo '<script src="/assets/js/app.js" defer></script></body></html>';
        return;
    }

    echo '<footer class="app-footer" data-scroll-reveal><span>© ' . date('Y') . ' Pustaka Emas · Perpustakaan Online</span>';
    echo '<span>Dilayani oleh instance: <code>' . e(instance_id()) . '</code></span></footer>';
    echo '</main></div></div>';

    echo '<div class="modal-backdrop" data-confirm-modal aria-hidden="true">';
    echo '<div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="confirm-title">';
    echo '<span class="modal-icon">' . icon('alert-circle', 24) . '</span>';
    echo '<h2 id="confirm-title">Konfirmasi tindakan</h2>';
    echo '<p data-confirm-text>Apakah Anda yakin ingin melanjutkan?</p>';
    echo '<div class="modal-actions">';
    echo '<button type="button" class="btn btn--ghost" data-confirm-cancel>Batal</button>';
    echo '<button type="button" class="btn btn--danger" data-confirm-ok>Ya, lanjutkan</button>';
    echo '</div></div></div>';

    echo '<script src="/assets/js/app.js" defer></script></body></html>';
}


