<?php
require_once __DIR__ . '/bootstrap.php';

$GLOBALS['SIA_REQUIRED_CYCLE'] = 'akuntansi';
$rootGuard = __DIR__ . '/../../../config/guard.php';
if (is_file($rootGuard)) {
    require_once $rootGuard;
}

if (!empty($_SESSION['sia_user']) && (empty($_SESSION['user']) || ($_SESSION['user']['username'] ?? '') !== ($_SESSION['sia_user']['username'] ?? ''))) {
    $uName = strtolower((string)($_SESSION['sia_user']['username'] ?? 'admin'));
    $roleMap = [
        'finance' => 'Staff Akuntansi',
        'manager' => 'Manajer Keuangan & Akuntansi',
    ];
    $_SESSION['user'] = [
        'id_user'      => (int)($_SESSION['sia_user']['id_user'] ?? 1),
        'username'     => $_SESSION['sia_user']['username'] ?? 'admin',
        'nama_lengkap' => $_SESSION['sia_user']['name'] ?? 'Administrator',
        'nama_role'    => $roleMap[$uName] ?? ($_SESSION['sia_user']['role'] ?? 'Administrator'),
    ];
}

if (empty($_SESSION['user'])) {
    header('Location: ' . appUrl('login.php'));
    exit;
}

function currentUser(): array
{
    return $_SESSION['user'] ?? [];
}

function isFullAdmin(?array $user = null): bool
{
    $user = $user ?? currentUser();
    if (strtolower((string)($user['username'] ?? '')) === 'admin') {
        return true;
    }
    $akses = strtolower((string)($_SESSION['sia_user']['siklus_akses'] ?? ''));
    $parts = array_map('trim', explode(',', $akses));
    return in_array('semua', $parts, true) || in_array('*', $parts, true);
}

function akutansiAccess(PDO $pdo, int $userId, string $modul = 'Jurnal & Laporan'): array
{
    if (isFullAdmin()) {
        return ['bisa_lihat' => 1, 'bisa_input' => 1, 'bisa_ubah' => 1, 'bisa_setujui' => 1];
    }
    $row = fetchOne($pdo,
        'SELECT h.bisa_lihat, h.bisa_input, h.bisa_ubah, h.bisa_setujui
         FROM ak_hak_akses h
         INNER JOIN ak_pengguna p ON p.id_role = h.id_role
         WHERE p.id_user = :id_user AND BINARY h.modul = BINARY :modul
         LIMIT 1',
        ['id_user' => $userId, 'modul' => $modul]
    );
    return $row ?: ['bisa_lihat' => 0, 'bisa_input' => 0, 'bisa_ubah' => 0, 'bisa_setujui' => 0];
}
