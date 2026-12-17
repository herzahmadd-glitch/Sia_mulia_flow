<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$user = currentUser();
if (!isFullAdmin() && ($user['nama_role'] ?? '') !== 'Staff Akuntansi') {
    http_response_code(403);
    exit('Hanya Staff Akuntansi yang dapat membuka penyiapan akun Staff Kasir awal.');
}

$count = (int)$pdo->query(
    "SELECT COUNT(*) FROM ak_pengguna p INNER JOIN ak_role r ON r.id_role = p.id_role
     WHERE p.status_aktif = 1 AND r.nama_role = 'Staff Kasir'"
)->fetchColumn();
if ($count > 0) {
    http_response_code(403);
    exit('Penyiapan ditutup karena akun Staff Kasir aktif sudah tersedia. Hubungi Administrator Sistem untuk penambahan akun berikutnya.');
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim((string)($_POST['nama_lengkap'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['konfirmasi_password'] ?? '');

    try {
        if ($name === '' || mb_strlen($name) > 100) {
            throw new RuntimeException('Nama lengkap wajib diisi dan maksimal 100 karakter.');
        }
        if (!preg_match('/^[A-Za-z0-9._-]{4,40}$/', $username)) {
            throw new RuntimeException('Username harus 4–40 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password minimal 8 karakter.');
        }
        if (!hash_equals($password, $confirm)) {
            throw new RuntimeException('Konfirmasi password tidak sama.');
        }
        $exists = fetchOne($pdo, 'SELECT id_user FROM ak_pengguna WHERE username = :username LIMIT 1', ['username' => $username]);
        if ($exists) {
            throw new RuntimeException('Username sudah digunakan. Pilih username lain.');
        }
        $role = fetchOne($pdo, "SELECT id_role FROM ak_role WHERE nama_role = 'Staff Kasir' LIMIT 1");
        if (!$role) {
            throw new RuntimeException('Role Staff Kasir tidak ditemukan pada tabel ak_role.');
        }
        $pdo->beginTransaction();
        // Kunci baris role agar dua permintaan penyiapan awal tidak membuat akun serentak.
        $roleLock = $pdo->prepare("SELECT id_role FROM ak_role WHERE nama_role = 'Staff Kasir' FOR UPDATE");
        $roleLock->execute();
        $countAgain = (int)$pdo->query(
            "SELECT COUNT(*) FROM ak_pengguna p INNER JOIN ak_role r ON r.id_role = p.id_role
             WHERE p.status_aktif = 1 AND r.nama_role = 'Staff Kasir'"
        )->fetchColumn();
        if ($countAgain > 0) {
            throw new RuntimeException('Akun Staff Kasir aktif sudah dibuat oleh proses lain.');
        }
        $insert = $pdo->prepare(
            'INSERT INTO ak_pengguna (username, password_hash, nama_lengkap, id_role, status_aktif)
             VALUES (:username, :hash, :nama, :role, 1)'
        );
        $insert->execute([
            'username' => $username,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'nama' => $name,
            'role' => (int)$role['id_role'],
        ]);
        $pdo->commit();
        $success = 'Akun Staff Kasir berhasil dibuat. Keluar dari sesi ini bila akun akan digunakan oleh petugas yang berbeda.';
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat akun Staff Kasir · SIA MBR</title>
    <link rel="stylesheet" href="<?= e(appUrl('assets/style.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-brand"><span class="brand-mark">▣</span><div><strong>SIA MBR</strong><small>Penyiapan pengguna</small></div></div>
        <h1>Buat akun Staff Kasir</h1>
        <p class="muted">Halaman penyiapan awal ini hanya tersedia selama belum ada Staff Kasir aktif. Akun ini diperlukan agar rekonsiliasi dilakukan oleh dua petugas berbeda.</p>
        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><a class="btn btn-primary btn-full" href="<?= e(appUrl('rekonsiliasi.php')) ?>">Kembali ke Rekonsiliasi</a>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <label>Nama lengkap<input type="text" name="nama_lengkap" maxlength="100" required></label>
                <label>Username<input type="text" name="username" minlength="4" maxlength="40" required autocomplete="username"></label>
                <label>Password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
                <label>Konfirmasi password<input type="password" name="konfirmasi_password" minlength="8" required autocomplete="new-password"></label>
                <button class="btn btn-primary btn-full" type="submit">Buat akun Staff Kasir</button>
            </form>
        <?php endif; ?>
        <p class="login-help"><a href="<?= e(appUrl('rekonsiliasi.php')) ?>">Kembali ke website</a></p>
    </main>
</body>
</html>
