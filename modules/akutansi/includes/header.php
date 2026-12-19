<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? 'dashboard.php';
$user = currentUser();
$navigation = [
    ['file' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'dashboard'],
    ['file' => 'jurnal_umum.php', 'label' => 'Jurnal Umum', 'icon' => 'journal'],
    ['file' => 'entri_jurnal.php', 'label' => 'Entri Jurnal', 'icon' => 'entry'],
    ['file' => 'buku_besar.php', 'label' => 'Buku Besar', 'icon' => 'ledger'],
    ['file' => 'rekonsiliasi.php', 'label' => 'Rekonsiliasi Kas-Bank', 'icon' => 'bank'],
    ['file' => 'laporan_siklus.php', 'label' => 'Laporan Siklus', 'icon' => 'report'],
    ['file' => 'validasi_laporan.php', 'label' => 'Validasi Laporan', 'icon' => 'validation'],
    ['file' => 'persetujuan_integrasi.php', 'label' => 'Persetujuan Integrasi', 'icon' => 'validation'],
];
$navIcons = [
    'dashboard' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="6.5" height="6.5" rx="1.2"/><rect x="14" y="3.5" width="6.5" height="6.5" rx="1.2"/><rect x="3.5" y="14" width="6.5" height="6.5" rx="1.2"/><rect x="14" y="14" width="6.5" height="6.5" rx="1.2"/></svg>',
    'journal' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h12M8 12h12M8 18h12"/><path d="M3.5 6h.01M3.5 12h.01M3.5 18h.01" stroke-linecap="round" stroke-width="2.8"/></svg>',
    'entry' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 5.5 4 4M4 20l4.3-.9L19 8.4a2.1 2.1 0 0 0-3-3L5.3 16.1 4 20Z"/><path d="M13 20h7"/></svg>',
    'ledger' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M3.5 9h17M9 9v11.5"/></svg>',
    'bank' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 9 9-5.5L21 9H3Z"/><path d="M5 10v8M9.7 10v8M14.3 10v8M19 10v8M3 20h18M2.5 22h19"/></svg>',
    'report' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h8l4 4v13H6a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2Z"/><path d="M14 3.5v4h4M8 12h8M8 16h8"/></svg>',
    'validation' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 6v5.5c0 4.7-3 7.8-8 9.5-5-1.7-8-4.8-8-9.5V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d6267">
    <title><?= e($pageTitle) ?> · SIA MBR</title>
    <link rel="stylesheet" href="<?= e(appUrl('assets/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('assets/ui-polish.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(appUrl('dashboard.php')) ?>" aria-label="SIA MBR, Dashboard">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="5" y="3.5" width="14" height="17" rx="2"/><path d="M8.5 7h7M8.5 10.5h7M8.5 14h4.5"/></svg>
            </span>
            <span><strong>SIA MBR</strong><small>Jurnal &amp; Laporan</small></span>
        </a>
        <div class="menu-caption">MENU</div>
        <nav class="side-nav" aria-label="Navigasi utama">
            <?php foreach ($navigation as $item): ?>
                <a class="nav-link <?= $activePage === $item['file'] ? 'active' : '' ?>"
                   href="<?= e(appUrl($item['file'])) ?>"
                   <?= $activePage === $item['file'] ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon"><?= $navIcons[$item['icon']] ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <a class="logout-link" href="<?= e(appUrl('logout.php')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"/></svg>
            <span>Keluar</span>
        </a>
    </aside>

    <section class="main-area">
        <header class="topbar">
            <div class="topbar-spacer"></div>
            <div class="user-menu">
                <span class="notice-icon" role="img" aria-label="Notifikasi">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                </span>
                <span class="avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20c.6-3.5 3-5.3 6.5-5.3s5.9 1.8 6.5 5.3"/><circle cx="12" cy="12" r="9.2"/></svg>
                </span>
                <span class="user-text">
                    <strong><?= e($user['nama_role'] ?? 'Pengguna') ?></strong>
                    <small><?= e($user['nama_lengkap'] ?? '') ?></small>
                </span>
                <span class="user-chevron" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></span>
            </div>
        </header>
        <main class="page-content">
<script>
/* Warm up internal pages before the user clicks, without delaying the current page. */
(function () {
    const warmed = new Set();
    const maxWarmups = 10;

    function warmLink(event) {
        const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || link.target === '_blank') return;
        if (link.dataset.noPrefetch !== undefined) return;

        const raw = link.getAttribute('href') || '';
        if (!raw || raw[0] === '#' || /^(mailto:|tel:|javascript:)/i.test(raw) || /logout|signout/i.test(raw)) return;

        let url;
        try { url = new URL(link.href, window.location.href); } catch (_) { return; }
        if (url.origin !== window.location.origin || url.href === window.location.href) return;
        if (warmed.has(url.href) || warmed.size >= maxWarmups) return;

        warmed.add(url.href);
        fetch(url.href, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'force-cache',
            priority: 'low'
        }).then(function (response) {
            if (response.ok) return response.arrayBuffer();
            throw new Error('Prefetch skipped');
        }).catch(function () {
            warmed.delete(url.href);
        });
    }

    document.addEventListener('pointerover', warmLink, { passive: true });
    document.addEventListener('pointerdown', warmLink, { passive: true });
    document.addEventListener('touchstart', warmLink, { passive: true });
    document.addEventListener('focusin', warmLink);
})();
</script>

