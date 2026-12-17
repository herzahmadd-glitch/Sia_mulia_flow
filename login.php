<?php
// Open the shared database connection once, then attach session storage to it.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
if (function_exists('sia_register_mysql_session_handler')) {
    sia_register_mysql_session_handler();
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$cycles = [
    'produksi'    => 'Siklus Produksi',
    'pengeluaran' => 'Siklus Pengeluaran',
    'penerimaan'  => 'Siklus Penerimaan',
    'penggajian'  => 'Siklus SDM & Penggajian',
    'akuntansi'   => 'Siklus Akuntansi',
];

$destinations = [
    'produksi'    => 'modules/produksi/sia-mbr-starter/index.php',
    'pengeluaran' => 'modules/pengeluaran/SIA_FINAL/index.php',
    'penerimaan'  => 'modules/penerimaan/sia-mbr-starter/index.php',
    'penggajian'  => 'modules/penggajian/sia-mbr-penggajian/index.php',
    'akuntansi'   => 'modules/akutansi/index.php',
];

$selected = $_POST['siklus'] ?? $_GET['siklus'] ?? '';
$error = '';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (!isset($cycles[$selected])) {
        $error = 'Pilih siklus terlebih dahulu.';
    } else {
        try {
        // PostgreSQL-compatible check; do not use MySQL SHOW COLUMNS / AFTER syntax.
        $chkCol = $pdo->prepare(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = current_schema()
               AND table_name = 'ak_pengguna'
               AND column_name = 'siklus_akses'
             LIMIT 1"
        );
        $chkCol->execute();
        if (!$chkCol->fetchColumn()) {
            $pdo->exec("ALTER TABLE ak_pengguna ADD COLUMN IF NOT EXISTS siklus_akses VARCHAR(100) NOT NULL DEFAULT ''");
        }
        // Do not let future account inserts inherit unrestricted access.
        // Existing explicit access values are not changed by ALTER COLUMN SET DEFAULT.
        $pdo->exec("ALTER TABLE ak_pengguna ALTER COLUMN siklus_akses SET DEFAULT ''");
        $seedAccounts = [
            ['ppic',       'password', 'Produksi / PPIC',              9,  'produksi'],
            ['gudang',     'password', 'Staff Gudang',                 7,  'produksi,pengeluaran,penerimaan'],
            ['qc',         'password', 'Quality Control (QC)',         8,  'produksi,pengeluaran'],
            ['purchasing', 'password', 'Staff Purchasing',             5,  'pengeluaran'],
            ['penjualan',  'password', 'Staff Penjualan',              1,  'penerimaan'],
            ['hr',         'password', 'HR / Payroll',                 11, 'penggajian'],
            ['finance',    'password', 'Finance (Staff Akuntansi)',     13, 'produksi,pengeluaran,penerimaan,penggajian,akuntansi'],
            ['manager',    'password', 'Manajer Keuangan & Akuntansi', 15, 'produksi,pengeluaran,penerimaan,penggajian,akuntansi'],
            ['admin',      'admin123', 'Administrator Terpadu',        16, 'semua'],
        ];
        $stmtChk = $pdo->prepare("SELECT id_user FROM ak_pengguna WHERE username = ? LIMIT 1");
        $stmtIns = $pdo->prepare("INSERT INTO ak_pengguna (id_user, username, password_hash, nama_lengkap, id_role, siklus_akses, status_aktif) VALUES (?, ?, ?, ?, ?, ?, 1)");
        foreach ($seedAccounts as [$u, $pw, $nama, $rid, $akses]) {
            $stmtChk->execute([$u]);
            if (!$stmtChk->fetch()) {
                $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id_user), 0) + 1 FROM ak_pengguna")->fetchColumn();
                $stmtIns->execute([$nextId, $u, password_hash($pw, PASSWORD_DEFAULT), $nama, $rid, $akses]);
            }
            // Akun yang sudah ada tidak ditimpa saat halaman login dibuka.
            // Ini menjaga password, role, status, dan hak akses yang telah diubah admin. 
        }
        $stmt = $pdo->prepare("SELECT p.id_user, p.username, p.nama_lengkap, p.password_hash, p.siklus_akses,
                                            r.nama_role
                                     FROM ak_pengguna p
                                     LEFT JOIN ak_role r ON r.id_role = p.id_role
                                     WHERE p.username = ? AND p.status_aktif = 1
                                     LIMIT 1");
        $stmt->execute([$username]);
        $account = $stmt->fetch();

        $allowedCycles = array_map(
            static fn($s) => strtolower(trim($s)),
            explode(',', (string)($account['siklus_akses'] ?? ''))
        );
        $hasCycleAccess = $account && (
            in_array('semua', $allowedCycles, true) ||
            in_array('*', $allowedCycles, true) ||
            in_array(strtolower($selected), $allowedCycles, true)
        );

        $hash = (string)($account['password_hash'] ?? '');
        $isPasswordHash = $hash !== '' && password_get_info($hash)['algo'] !== null;
        $validPassword = $account && (
            ($isPasswordHash && password_verify($password, $hash)) ||
            (!$isPasswordHash && $hash !== '' && hash_equals($hash, $password))
        );

        if (!$account || !$hasCycleAccess || !$validPassword) {
            $error = 'Username atau password salah, atau akun tidak memiliki akses ke siklus ini.';
        } else {
            // Migrasi aman: password lama yang tersimpan sebagai teks biasa
            // diubah menjadi hash setelah autentikasi berhasil.
            if (!$isPasswordHash) {
                $upgrade = $pdo->prepare('UPDATE ak_pengguna SET password_hash = ? WHERE id_user = ?');
                $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), (int)$account['id_user']]);
            }
            session_regenerate_id(true);
            $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            if ($base === '.' || $base === '/') {
                $base = '';
            }

            $_SESSION['sia_base']    = $base;
            $_SESSION['sia_user_id'] = (int)$account['id_user'];
            $_SESSION['sia_user']    = [
                'id_user'      => (int)$account['id_user'],
                'username'     => $account['username'],
                'name'         => $account['nama_lengkap'],
                'role'         => $account['nama_role'] ?? '',
                'siklus_akses' => $account['siklus_akses'],
            ];
            $_SESSION['sia_cycle'] = $selected;

            $roleName = strtolower((string)($account['nama_role'] ?? ''));
            $cycleAccess = array_map('trim', explode(',', strtolower((string)$account['siklus_akses'])));
            $isFullCycleAdmin = in_array('semua', $cycleAccess, true) || in_array('*', $cycleAccess, true);
            // Akses ke seluruh siklus bukan berarti kewenangan transaksi payroll.
            // Hanya role Manajer yang boleh menyetujui; role HRD/staf tetap staf.
            // Administrator Sistem (role 16) tidak diberi hak transaksi payroll.
            $payrollRole = (strpos($roleName, 'manajer') !== false)
                ? 'manajer'
                : ((strpos($roleName, 'staff') !== false || strpos($roleName, 'staf') !== false)
                    ? 'staf'
                    : 'none');
            $_SESSION['user'] = [
                'id_user'      => (int)$account['id_user'],
                'username'     => $account['username'],
                'nama'         => $account['nama_lengkap'],
                'nama_lengkap' => $account['nama_lengkap'],
                'nama_user'    => $account['nama_lengkap'],
                'peran'        => $payrollRole,
                'nama_role'    => $account['nama_role'] ?? '',
            ];

            header('Location: ' . $base . '/' . $destinations[$selected]);
            exit;
        }
        } catch (Throwable $e) {
            error_log('MuliaFlow login database error: ' . $e->getMessage());
            $error = 'Terjadi kesalahan saat memproses login. Periksa konfigurasi database dan Runtime Logs.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk · MuliaFlow SIA</title>
<style>
:root{--teal:#087b78;--deep:#075b5c;--ink:#163b3e;--muted:#718184;--line:#dce6e5;--paper:#f1f4f4}
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:var(--paper);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--ink);display:grid;place-items:center;padding:28px}
.shell{width:min(100%,1040px);min-height:620px;display:grid;grid-template-columns:1fr 1fr;border-radius:22px;overflow:hidden;background:#fff;box-shadow:0 24px 70px rgba(12,55,57,.12)}
.brand-panel{position:relative;overflow:hidden;background:linear-gradient(145deg,#0c8985 0%,#07686a 58%,#064e55 100%);padding:48px;color:#fff;display:flex;flex-direction:column;justify-content:space-between}
.brand-panel:before,.brand-panel:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.12);border-radius:50%;width:440px;height:440px;right:-190px;top:100px;box-shadow:0 0 0 28px rgba(255,255,255,.025),0 0 0 58px rgba(255,255,255,.02)}
.brand-panel:after{width:300px;height:300px;right:-105px;top:170px;box-shadow:0 0 0 22px rgba(255,255,255,.025)}
.brand,.hero,.panel-foot{position:relative;z-index:1}.brand{display:flex;align-items:center;gap:12px;font-size:17px;font-weight:800;letter-spacing:-.03em}.mark{width:38px;height:38px;border-radius:11px;background:#fff;color:var(--teal);display:grid;place-items:center;font-size:21px;font-weight:900}.hero{max-width:390px;margin:30px 0}.eyebrow{font-size:11px;letter-spacing:.17em;text-transform:uppercase;font-weight:800;color:#a9e6df}.hero h1{font-size:clamp(34px,4vw,48px);line-height:1.08;letter-spacing:-.045em;margin:16px 0}.hero p{font-size:15px;line-height:1.75;color:rgba(255,255,255,.78);max-width:350px}.panel-foot{font-size:12px;color:rgba(255,255,255,.65)}
.form-panel{display:flex;align-items:center;justify-content:center;padding:48px 42px}.form-wrap{width:min(100%,370px)}.form-wrap h2{font-size:28px;letter-spacing:-.04em;margin:0 0 8px;color:#183b3d}.intro{font-size:13px;color:var(--muted);margin:0 0 30px;line-height:1.6}.field{margin:0 0 18px}label{display:block;font-size:12px;font-weight:750;color:#29484a;margin:0 0 8px}input,select{appearance:none;width:100%;height:48px;padding:0 14px;border:1px solid var(--line);border-radius:9px;background:#fff;color:#183b3d;font:inherit;font-size:14px;outline:none;transition:border-color .2s,box-shadow .2s}input:focus,select:focus{border-color:#0c8985;box-shadow:0 0 0 3px rgba(12,137,133,.12)}select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%236b8182' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:40px}.submit{width:100%;height:49px;border:0;border-radius:9px;background:linear-gradient(90deg,#087b78,#096b6b);color:white;font-size:14px;font-weight:800;cursor:pointer;margin-top:8px;box-shadow:0 8px 18px rgba(8,123,120,.18);transition:transform .15s,filter .15s}.submit:hover{filter:brightness(1.05);transform:translateY(-1px)}.hint{margin:22px 0 0;text-align:center;font-size:11px;line-height:1.6;color:#859496}.error{margin:0 0 18px;padding:12px 13px;background:#fff1f0;border:1px solid #ffd8d4;color:#a83229;border-radius:9px;font-size:12px;line-height:1.5}.small-brand{display:none}
@media(max-width:720px){body{padding:14px}.shell{grid-template-columns:1fr;min-height:0}.brand-panel{padding:26px 28px;min-height:250px}.hero{margin:34px 0 18px}.hero h1{font-size:32px}.hero p{font-size:13px}.panel-foot{display:none}.form-panel{padding:34px 26px 38px}.form-wrap h2{font-size:25px}}
</style>
</head>
<body>
<main class="shell">
 <section class="brand-panel">
  <div class="brand"><span class="mark">M</span><span>MuliaFlow</span></div>
  <div class="hero"><div class="eyebrow">Sistem Informasi Akuntansi</div><h1>Satu alur untuk seluruh siklus akuntansi.</h1><p>Kelola proses bisnis, data, dan informasi keuangan perusahaan dalam satu sistem yang terintegrasi.</p></div>
  <div class="panel-foot">SIA · PT Mulia Flow Tbk</div>
 </section>
 <section class="form-panel">
  <div class="form-wrap">
   <h2>Masuk</h2><p class="intro">Pilih siklus dan masukkan akun sesuai bagian kamu.</p>
   <?php if($error):?><p class="error"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></p><?php endif;?>
   <form method="post" autocomplete="on">
    <div class="field"><label for="siklus">Siklus</label><select id="siklus" name="siklus" required><option value="">Pilih siklus</option><?php foreach($cycles as $key=>$label):?><option value="<?=htmlspecialchars($key,ENT_QUOTES,'UTF-8')?>" <?=$selected===$key?'selected':''?>><?=htmlspecialchars($label,ENT_QUOTES,'UTF-8')?></option><?php endforeach;?></select></div>
    <div class="field"><label for="username">Username</label><input id="username" name="username" placeholder="Masukkan username" autocomplete="username" required value="<?=htmlspecialchars($_POST['username']??'',ENT_QUOTES,'UTF-8')?>"></div>
    <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required></div>
    <button class="submit" type="submit">Masuk ke MuliaFlow</button>
   </form>
   <p class="hint">Gunakan akun yang diberikan administrator. Untuk berpindah siklus, buka portal utama atau logout.</p>
  </div>
 </section>
</main>
</body></html>