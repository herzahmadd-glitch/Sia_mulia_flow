<?php
/**
 * Bootstrap bersama: sesi, CSRF, helper, daftar menu, dan pengguna aktif.
 */
require_once __DIR__ . '/../config/database.php';

// Register persistent PostgreSQL session storage before starting the session.
// This prevents Vercel instances from losing sessions between requests.
$sessionConfig = __DIR__ . '/../../../../config/session.php';
if (is_file($sessionConfig)) {
    require_once $sessionConfig;
    if (function_exists('sia_register_mysql_session_handler')) {
        sia_register_mysql_session_handler();
    }
}

if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    // Old cookies may point to a session written by the previous storage/serializer.
    // Suppress decode warnings and start a clean session if the old one is invalid.
    $started = @session_start();
    if (!$started && session_status() !== PHP_SESSION_ACTIVE) {
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_id('');
        @session_start();
    }
}

$GLOBALS['SIA_REQUIRED_CYCLE'] = 'produksi';
$rootGuard = __DIR__ . '/../../../../config/guard.php';
if (is_file($rootGuard)) {
    require_once $rootGuard;
}

if (!defined('APP_AUTH_SECRET')) {
    define('APP_AUTH_SECRET', getenv('APP_KEY') ?: 'sia-mbr-secret-key-2026');
}

function setAuthCookie(int $userId): void
{
    $exp = time() + (86400 * 7);
    $payload = $userId . '|' . $exp;
    $sig = hash_hmac('sha256', $payload, APP_AUTH_SECRET);
    setcookie('sia_auth', $payload . '|' . $sig, [
        'expires'  => $exp,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clearAuthCookie(): void
{
    setcookie('sia_auth', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

if (empty($_SESSION['sia_user_id']) && !empty($_COOKIE['sia_auth'])) {
    $parts = explode('|', (string) $_COOKIE['sia_auth']);
    if (count($parts) === 3) {
        [$uid, $exp, $sig] = $parts;
        $expected = hash_hmac('sha256', $uid . '|' . $exp, APP_AUTH_SECRET);
        if ((int) $exp > time() && hash_equals($expected, $sig)) {
            $_SESSION['sia_user_id'] = (int) $uid;
            if (empty($_SESSION['sia_cycle'])) {
                $_SESSION['sia_cycle'] = 'produksi';
            }
        }
    }
}

if (empty($_SESSION['sia_csrf_token'])) {
    $_SESSION['sia_csrf_token'] = bin2hex(random_bytes(32));
}

if (!defined('MENUS')) {
    define('MENUS', [
        'dashboard'            => ['label' => 'Dashboard', 'icon' => '▦'],
        'master-bahan'         => ['label' => 'Master Bahan & Produk', 'icon' => '▤'],
        'bom'                  => ['label' => 'BOM', 'icon' => '◇'],
        'perintah-produksi'    => ['label' => 'Perintah Produksi', 'icon' => '▣'],
        'permintaan-bahan'     => ['label' => 'Permintaan Bahan', 'icon' => '⇧'],
        'pemeriksaan-mutu'     => ['label' => 'Pemeriksaan Mutu', 'icon' => '✓'],
        'penerimaan-barang-jadi' => ['label' => 'Penerimaan Barang Jadi', 'icon' => '▧'],
        'persetujuan'          => ['label' => 'Persetujuan', 'icon' => '☷'],
        'biaya-hpp'            => ['label' => 'Biaya & HPP', 'icon' => 'Rp'],
        'laporan'              => ['label' => 'Laporan', 'icon' => '▥'],
        'integrasi-persediaan' => ['label' => 'Integrasi Persediaan', 'icon' => '⇄'],
        'permintaan-ppic' => ['label' => 'Antrean Permintaan PPIC', 'icon' => '⇧'],
    ]);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatQuantity($value): string
{
    $formatted = number_format((float) $value, 2, ',', '.');
    return rtrim(rtrim($formatted, '0'), ',');
}

function formatRupiah($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['sia_csrf_token']) . '">';
}

function verifyCsrf(): void
{
    $posted = $_POST['csrf_token'] ?? '';
    if (!is_string($posted) || !hash_equals($_SESSION['sia_csrf_token'], $posted)) {
        throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(?string $message = null, string $type = 'success')
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $data = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $data;
}

function currentUser(): ?array
{
    static $user = false;
    if (!empty($_SESSION['sia_user']) && strtolower((string) ($_SESSION['sia_cycle'] ?? '')) === 'produksi') {
        $idUser = (int) ($_SESSION['sia_user']['id_user'] ?? 1);
        return $user = [
            'id_user'      => $idUser > 0 ? $idUser : 1,
            'nama_lengkap' => $_SESSION['sia_user']['name'] ?? $_SESSION['sia_user']['username'] ?? 'Pengguna',
            'peran'        => $_SESSION['sia_user']['role'] ?? $_SESSION['sia_user']['name'] ?? 'pengguna',
            'ready'        => true,
        ];
    }
    if ($user !== false) {
        return $user;
    }

    $id = (int) ($_SESSION['sia_user_id'] ?? 0);
    if ($id <= 0) {
        return $user = null;
    }

    if (
        isset($_SESSION['sia_user_profile']) &&
        (int) ($_SESSION['sia_user_profile']['id_user'] ?? 0) === $id
    ) {
        return $user = $_SESSION['sia_user_profile'];
    }

    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT id_user, nama_lengkap, siklus_akses AS peran FROM ak_pengguna WHERE id_user = :id AND status_aktif = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $user = $row + ['ready' => true];
            $_SESSION['sia_user_profile'] = $user;
            return $user;
        }
    } catch (PDOException $e) {
    }

    unset($_SESSION['sia_user_id'], $_SESSION['sia_user_profile']);
    clearAuthCookie();
    return $user = null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        $base = rtrim((string) ($_SESSION['sia_base'] ?? ''), '/');
        if ($base === '') {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $pos = strpos($scriptDir, '/modules/');
            $base = $pos !== false ? substr($scriptDir, 0, $pos) : ($scriptDir === '/' ? '' : $scriptDir);
        }
        header('Location: ' . $base . '/login.php?siklus=produksi');
        exit;
    }
    return $user;
}

function allUsers(): array
{
    try {
        return getPDO()->query('SELECT id_user, nama_lengkap, siklus_akses AS peran FROM ak_pengguna WHERE status_aktif = 1 ORDER BY id_user')->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($p, 0, 1)) : strtoupper(substr($p, 0, 1));
    }
    return $out !== '' ? $out : '?';
}