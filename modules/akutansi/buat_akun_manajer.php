<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$user = currentUser();
$userId = (int)($user['id_user'] ?? 0);
$userRole = (string)($user['nama_role'] ?? '');
$pageTitle = 'Buat Akun Manajer';
$activePage = 'validasi_laporan.php';

if (!isFullAdmin() && !in_array($userRole, ['Staff Akuntansi', 'Administrator Sistem'], true)) {
    http_response_code(403);
    exit('Hanya Staff Akuntansi atau Administrator Sistem yang dapat menjalankan penyiapan awal akun manajer.');
}
$access = akutansiAccess($pdo, $userId, 'Jurnal & Laporan');
if (!$access || (int)$access['bisa_input'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki izin untuk menyiapkan akun manajer.');
}

$activeManagerCount = (int)(fetchOne($pdo,
    "SELECT COUNT(*) AS jumlah FROM ak_pengguna p
     INNER JOIN ak_role r ON r.id_role = p.id_role
     WHERE p.status_aktif = 1 AND BINARY r.nama_role = BINARY 'Manajer Keuangan & Akuntansi'"
)['jumlah'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $activeManagerCount === 0) {
    verifyCsrf();
    $name = trim((string)($_POST['nama_lengkap'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    try {
        if ($name === '' || mb_strlen($name) > 100) {
            throw new RuntimeException('Nama lengkap wajib diisi dan maksimal 100 karakter.');
        }
        if (!preg_match('/^[A-Za-z0-9._-]{4,40}$/', $username)) {
            throw new RuntimeException('Username harus 4–40 karakter, hanya huruf, angka, titik, garis bawah, atau tanda hubung.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password minimal 8 karakter.');
        }
        if ($password !== $confirm) {
            throw new RuntimeException('Konfirmasi password tidak sama.');
        }
        $duplicate = fetchOne($pdo, 'SELECT id_user FROM ak_pengguna WHERE BINARY username = BINARY :username LIMIT 1', ['username' => $username]);
        if ($duplicate) {
            throw new RuntimeException('Username sudah digunakan. Pilih username lain.');
        }
        $managerRole = fetchOne($pdo,
            "SELECT id_role FROM ak_role WHERE BINARY nama_role = BINARY 'Manajer Keuangan & Akuntansi' LIMIT 1"
        );
        if (!$managerRole) {
            throw new RuntimeException('Role Manajer Keuangan & Akuntansi tidak ditemukan pada tabel ak_role.');
        }
        $stmt = $pdo->prepare(
            'INSERT INTO ak_pengguna (username, password_hash, nama_lengkap, id_role, status_aktif)
             VALUES (:username, :password_hash, :nama, :role, 1)'
        );
        $stmt->execute([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'nama' => $name,
            'role' => $managerRole['id_role'],
        ]);
        $activeManagerCount = 1;
        $success = 'Akun Manajer Keuangan & Akuntansi berhasil dibuat. Keluar dari akun Staff Akuntansi, lalu login menggunakan akun manajer baru untuk melakukan validasi dan penguncian periode.';
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="panel manager-create-panel">
    <div class="page-heading"><div><h1>Buat akun Manajer Keuangan &amp; Akuntansi</h1><p>Penyiapan satu kali untuk proses validasi laporan dan penguncian periode.</p></div></div>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
        <a class="btn btn-primary" href="<?= e(appUrl('logout.php')) ?>">Keluar dan login sebagai Manajer</a>
    <?php elseif ($activeManagerCount > 0): ?>
        <div class="alert alert-success">Sudah terdapat akun Manajer Keuangan &amp; Akuntansi aktif. Penyiapan akun baru dinonaktifkan.</div>
        <a class="btn btn-outline" href="<?= e(appUrl('validasi_laporan.php')) ?>">Kembali ke Validasi Laporan</a>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="alert alert-danger">Gunakan akun ini oleh orang yang berbeda dari penyusun laporan. Jangan membagikan password atau memakai satu akun untuk dua peran.</div>
        <form method="post" class="form-stack manager-create-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Nama lengkap<input type="text" name="nama_lengkap" maxlength="100" required></label>
            <label>Username<input type="text" name="username" minlength="4" maxlength="40" pattern="[A-Za-z0-9._-]+" required autocomplete="username"></label>
            <label>Password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
            <label>Konfirmasi password<input type="password" name="password_confirm" minlength="8" required autocomplete="new-password"></label>
            <button class="btn btn-primary" type="submit">Buat akun Manajer</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
