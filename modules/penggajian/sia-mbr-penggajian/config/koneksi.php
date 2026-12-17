<?php
date_default_timezone_set('Asia/Jakarta');
// Register the shared PostgreSQL-backed session handler before starting a session.
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penggajian';
require_once __DIR__ . '/../../../../config/guard.php';

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int)(getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$db   = getenv('DB_NAME') ?: 'sia_mulia_flow';
$ca   = getenv('DB_CA') ?: null;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function ($e) {
    error_log($e);
    http_response_code(500);
    echo '<div style="font-family:sans-serif;max-width:560px;margin:60px auto"><h3>Terjadi kesalahan</h3><p>'
        . htmlspecialchars($e->getMessage()) . '</p><p><a href="javascript:history.back()">Kembali</a></p></div>';
});

$conn = mysqli_init();
if (!$conn) {
    throw new RuntimeException('Gagal menginisialisasi koneksi MySQLi.');
}

$useSsl = in_array(strtolower((string)(getenv('DB_SSL') ?: '')), ['1', 'true', 'yes', 'required'], true);
if ($ca && file_exists($ca)) {
    mysqli_ssl_set($conn, null, null, $ca, null, null);
} elseif ($useSsl) {
    mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
}
$clientFlags = (($ca && file_exists($ca)) || $useSsl) ? MYSQLI_CLIENT_SSL : 0;
mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, $clientFlags);
mysqli_set_charset($conn, 'utf8mb4');

// ---------- Query dengan parameter ----------
function q($sql, array $p = []) {
    global $conn;
    $st = mysqli_prepare($conn, $sql);
    if ($p) {
        $p = array_values($p);
        mysqli_stmt_bind_param($st, str_repeat('s', count($p)), ...$p);
    }
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    return $res === false ? true : $res;
}
function rows($sql, array $p = []) { return mysqli_fetch_all(q($sql, $p), MYSQLI_ASSOC); }
function row($sql, array $p = [])  { return mysqli_fetch_assoc(q($sql, $p)) ?: null; }
function val($sql, array $p = [])  { $r = mysqli_fetch_row(q($sql, $p)); return $r[0] ?? null; }

// ---------- Format ----------
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function formatRp($angka) { return "Rp " . number_format((float)$angka, 0, ',', '.'); }
function formatAngka($angka) { return number_format((float)$angka, 0, ',', '.'); }
function tglId($v) { return $v ? date('d/m/Y', strtotime($v)) : '-'; }
function namaBulan($bln) {
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $bulan[(int)$bln] ?? '-';
}
function namaPeriode($p) { return $p ? namaBulan($p['bulan']) . ' ' . $p['tahun'] : 'belum ada periode'; }
function kelasStatus($s) {
    if (in_array($s, ['Disetujui', 'Posted', 'Aktif', 'Terverifikasi', 'Hadir'])) return 'st-green';
    if (in_array($s, ['Ditolak', 'Alpha'])) return 'st-red';
    if (in_array($s, ['Dibayar', 'Selesai'])) return 'st-teal';
    if (in_array($s, ['Draft', 'Nonaktif'])) return 'st-gray';
    return 'st-yellow';
}
function badge($s) { return '<span class="badge-pill ' . kelasStatus($s) . '">' . e($s) . '</span>'; }

// ---------- Pesan & redirect ----------
function setFlash($pesan, $tipe = 'success') { $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe]; }
function kembali($url, $pesan = null, $tipe = 'success') {
    if ($pesan) setFlash($pesan, $tipe);
    header("Location: $url");
    exit;
}

// ---------- Login, peran, token form ----------
function pengguna() { return $_SESSION['user'] ?? null; }
function isStaf()    {
    $u = pengguna() ?? [];
    // Administrator terpadu memiliki hak lintas peran, termasuk input payroll.
    return ($u['peran'] ?? '') === 'staf' || strtolower((string)($u['username'] ?? ($_SESSION['sia_user']['username'] ?? ''))) === 'admin';
}
function isManajer() {
    $u = pengguna() ?? [];
    // Admin terpadu memiliki hak lintas peran, termasuk persetujuan payroll.
    // Username diperiksa dari kedua sumber sesi agar konsisten dengan guard utama.
    $username = strtolower((string)($u['username'] ?? ($_SESSION['sia_user']['username'] ?? '')));
    $role = strtolower((string)($u['peran'] ?? ($_SESSION['sia_user']['role'] ?? '')));
    return $role === 'manajer' || $username === 'admin';
}
function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
// Hanya Staff MSDM yang boleh menginput / mengubah data
function wajibStaf($url) {
    if (!isStaf()) kembali($url, 'Aksi ini hanya untuk Staff MSDM.', 'danger');
}

$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? 'index.php', PHP_URL_PATH) ?: 'index.php';
$halaman = basename($reqPath) ?: 'index.php';
if ($halaman !== 'login.php' && !pengguna()) kembali('login.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    kembali($halaman, 'Sesi form kedaluwarsa, silakan ulangi.', 'danger');
}


/**
 * Sinkronkan biaya TKL yang sudah masuk daftar gaji disetujui ke biaya produksi.
 * Kunci relasi: pay_jam_kerja_tkl.no_pesanan = pr_perintah_produksi.no_perintah.
 * Setiap baris timesheet hanya dapat dipindahkan satu kali (tabel audit integrasi).
 */
function siaSinkronBiayaTklPayroll($idDaftarGaji) {
    global $conn;
    $idDaftarGaji = (int)$idDaftarGaji;
    if ($idDaftarGaji <= 0) return ['masuk' => 0, 'dilewati' => 0];

    $daftar = row("SELECT d.id_daftar_gaji, d.status, p.tanggal_mulai, p.tanggal_akhir
                   FROM pay_daftar_gaji d JOIN pay_periode_gaji p USING(id_periode)
                   WHERE d.id_daftar_gaji=?", [$idDaftarGaji]);
    if (!$daftar || $daftar['status'] !== 'Disetujui') {
        return ['masuk' => 0, 'dilewati' => 0];
    }

    // Jangan mengasumsikan ID pengguna antar-modul sama. Cari akun akuntansi produksi.
    $operatorProduksi = (int)(val("SELECT id_user FROM pr_pengguna
        WHERE status_aktif=1 AND (peran LIKE '%Akuntansi%' OR peran LIKE '%Akuntan%')
        ORDER BY id_user LIMIT 1") ?? 0);
    if ($operatorProduksi <= 0) {
        return ['masuk' => 0, 'dilewati' => 0, 'alasan' => 'Akun Staff Akuntansi Produksi belum tersedia.'];
    }

    $data = rows("SELECT t.id_jam_tkl, t.tanggal, t.no_pesanan, t.biaya_tkl, k.nama
        FROM pay_jam_kerja_tkl t
        JOIN pay_karyawan k ON k.id_karyawan=t.id_karyawan
        JOIN pay_detail_gaji dg ON dg.id_karyawan=t.id_karyawan AND dg.id_daftar_gaji=?
        JOIN pay_periode_gaji pg ON pg.id_periode=(SELECT id_periode FROM pay_daftar_gaji WHERE id_daftar_gaji=?)
        JOIN pr_perintah_produksi pp ON pp.no_perintah=t.no_pesanan
        LEFT JOIN pr_hpp_produksi h ON h.no_perintah=pp.no_perintah
        LEFT JOIN sia_integrasi_payroll_tkl x ON x.id_jam_tkl=t.id_jam_tkl
        WHERE t.tanggal BETWEEN pg.tanggal_mulai AND pg.tanggal_akhir
          AND t.status='Terverifikasi' AND x.id_jam_tkl IS NULL AND h.no_perintah IS NULL
          AND pp.status_produksi IN ('Direncanakan','Berjalan','Pemeriksaan Mutu','Produksi Ulang','Disetujui')
        ORDER BY t.tanggal, t.id_jam_tkl", [$idDaftarGaji, $idDaftarGaji]);

    $masuk = 0;
    $dilewati = 0;
    mysqli_begin_transaction($conn);
    try {
        $insBiaya = mysqli_prepare($conn, "INSERT INTO pr_biaya_produksi
            (no_perintah, jenis_biaya, keterangan, jumlah_biaya, tanggal_catat, id_user_akuntansi)
            VALUES (?, 'TKL', ?, ?, ?, ?)");
        $insAudit = mysqli_prepare($conn, "INSERT INTO sia_integrasi_payroll_tkl
            (id_jam_tkl, id_daftar_gaji, id_biaya, no_perintah, nilai_tkl)
            VALUES (?, ?, ?, ?, ?)");
        foreach ($data as $r) {
            $nilai = (float)$r['biaya_tkl'];
            if ($nilai <= 0) { $dilewati++; continue; }
            $ket = 'Payroll ' . $daftar['id_daftar_gaji'] . ' / TKL ' . $r['nama'] . ' / timesheet #' . $r['id_jam_tkl'];
            $tanggal = $r['tanggal'];
            $noPerintah = $r['no_pesanan'];
            $idJam = (int)$r['id_jam_tkl'];
            mysqli_stmt_bind_param($insBiaya, 'ssdsi', $noPerintah, $ket, $nilai, $tanggal, $operatorProduksi);
            mysqli_stmt_execute($insBiaya);
            $idBiaya = mysqli_insert_id($conn);
            mysqli_stmt_bind_param($insAudit, 'iiisd', $idJam, $idDaftarGaji, $idBiaya, $noPerintah, $nilai);
            mysqli_stmt_execute($insAudit);
            $masuk++;
        }
        mysqli_stmt_close($insBiaya);
        mysqli_stmt_close($insAudit);
        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
    return ['masuk' => $masuk, 'dilewati' => $dilewati];
}

/** Kirim peristiwa payroll ke antrean jurnal terpusat pada koneksi yang sama. */
function siaKirimPeristiwaPayroll($kode, $referensi, $tanggal, array $komponen, $refBank = null, $keterangan = null) {
    global $conn;
    $json = json_encode($komponen, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $stmt = mysqli_prepare($conn, "CALL sp_terima_peristiwa(?, ?, ?, ?, NULL, ?, ?, @sia_pay_no_jurnal, @sia_pay_status)");
    mysqli_stmt_bind_param($stmt, 'ssssss', $kode, $referensi, $tanggal, $json, $refBank, $keterangan);
    mysqli_stmt_execute($stmt);
    do { if ($res = mysqli_stmt_get_result($stmt)) { mysqli_free_result($res); } } while (mysqli_stmt_more_results($stmt) && mysqli_stmt_next_result($stmt));
    mysqli_stmt_close($stmt);
    $res = mysqli_query($conn, "SELECT @sia_pay_no_jurnal AS no_jurnal, @sia_pay_status AS status");
    $out = mysqli_fetch_assoc($res);
    mysqli_free_result($res);
    if (!$out || $out['status'] !== 'Berhasil' || !$out['no_jurnal']) {
        throw new RuntimeException("Sinkronisasi jurnal {$kode} gagal.");
    }
    return $out;
}

require_once __DIR__ . '/aturan.php';
require_once __DIR__ . '/gaji.php';