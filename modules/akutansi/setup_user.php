<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$activeUsers = (int)$pdo->query('SELECT COUNT(*) FROM ak_pengguna WHERE status_aktif = 1')->fetchColumn();
if ($activeUsers > 0) {
    http_response_code(403);
    exit('Akun aktif sudah tersedia. Hapus file setup_user.php dari folder website.');
}

$error = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $fullName = trim((string)($_POST['nama_lengkap'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($fullName === '' || $username === '' || strlen($username) > 40) {
        $error = 'Nama lengkap dan username wajib diisi (username maksimal 40 karakter).';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password belum sama.';
    } else {
        try {
            $role = fetchOne($pdo, "SELECT id_role FROM ak_role WHERE nama_role = 'Staff Akuntansi' LIMIT 1");
            if (!$role) {
                throw new RuntimeException('Role Staff Akuntansi tidak ditemukan. Pastikan skrip SQL sudah diimpor seluruhnya.');
            }
            $stmt = $pdo->prepare(
                'INSERT INTO ak_pengguna (username, password_hash, nama_lengkap, id_role, status_aktif)
                 VALUES (:username, :password_hash, :nama_lengkap, :id_role, 1)'
            );
            $stmt->execute([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'nama_lengkap' => $fullName,
                'id_role' => $role['id_role'],
            ]);
            $success = true;
        } catch (Throwable $exception) {
            $error = 'Gagal membuat akun: ' . $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Akun Pertama · SIA MBR</title><link rel="stylesheet" href="<?= e(appUrl('assets/style.css')) ?>">
</head>
<body class="login-page">
<div class="login-card">
    <div class="login-brand"><span class="brand-mark">▣</span><div><strong>SIA MBR</strong><small>Setup akun pertama</small></div></div>
    <?php if ($success): ?>
        <div class="alert alert-success">Akun Staff Akuntansi berhasil dibuat. Hapus file <strong>setup_user.php</strong> dari folder website, lalu login.</div>
        <a class="btn btn-primary btn-full" href="<?= e(appUrl('login.php')) ?>">Ke halaman login</a>
    <?php else: ?>
        <h1>Buat akun pertama</h1><p class="muted">Akun ini akan menggunakan role Staff Akuntansi.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Nama lengkap<input name="nama_lengkap" maxlength="100" required></label>
            <label>Username<input name="username" maxlength="40" required></label>
            <label>Password (minimal 8 karakter)<input type="password" name="password" minlength="8" required></label>
            <label>Konfirmasi password<input type="password" name="confirm_password" minlength="8" required></label>
            <button class="btn btn-primary btn-full" type="submit">Buat akun</button>
        </form>
        <p class="login-help"><a href="<?= e(appUrl('login.php')) ?>">Kembali ke login</a></p>
    <?php endif; ?>
</div>
</body>
</html>
