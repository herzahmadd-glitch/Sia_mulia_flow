<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        $stmt = db()->prepare(
            'SELECT p.id_user, p.username, p.password_hash, p.nama_lengkap, r.nama_role
             FROM ak_pengguna p
             INNER JOIN ak_role r ON r.id_role = p.id_role
             WHERE p.username = :username AND p.status_aktif = 1
             LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $account = $stmt->fetch();

        if ($account && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            unset($account['password_hash']);
            $_SESSION['user'] = $account;
            $update = db()->prepare('UPDATE ak_pengguna SET last_login = NOW() WHERE id_user = :id');
            $update->execute(['id' => $account['id_user']]);
            header('Location: ' . appUrl('dashboard.php'));
            exit;
        }
        $error = 'Username atau password tidak sesuai, atau akun sedang tidak aktif.';
    } catch (Throwable $exception) {
        $error = 'Koneksi/database bermasalah: ' . $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · SIA MBR</title>
    <link rel="stylesheet" href="<?= e(appUrl('assets/style.css')) ?>">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-brand"><span class="brand-mark">▣</span><div><strong>SIA MBR</strong><small>Jurnal &amp; Laporan</small></div></div>
        <h1>Selamat datang</h1>
        <p class="muted">Masuk ke Sistem Informasi Akuntansi PT Mulia Boga Raya.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Username<input type="text" name="username" required autocomplete="username" autofocus></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="btn btn-primary btn-full" type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>
