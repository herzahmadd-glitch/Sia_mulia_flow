<?php
/*
 * Penerimaan Kas Otomatis
 * Dari satu mutasi bank kredit, pilih pelanggan dan invoice terbuka. Sistem membuat
 * penerimaan kas, mengalokasikan ke invoice (urut jatuh tempo), memperbarui status,
 * dan mengirim peristiwa PD-KAS, seluruhnya dalam satu transaksi.
 */
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../config/integrasi_siklus.php';

$pdo = getPDO();
$pesan = '';
$jenisPesan = 'info';

function otoRp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function otoE($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Petugas: sama dengan halaman Penerimaan Kas.
$sessionUserId = (int)($_SESSION['id_pengguna'] ?? 0);
$operatorTetap = null;
if ($sessionUserId) {
    $st = $pdo->prepare("SELECT id_pengguna, nama, peran FROM pd_pengguna
        WHERE id_pengguna = ? AND peran IN ('Staff Kasir/Keuangan', 'Staff Akuntansi') LIMIT 1");
    $st->execute([$sessionUserId]);
    $operatorTetap = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Alokasi FIFO: mengembalikan [no_invoice => jumlah] untuk daftar invoice terurut. */
function otoAlokasiFifo(array $invoices, float $jumlah): array {
    $out = [];
    $sisa = $jumlah;
    foreach ($invoices as $inv) {
        if ($sisa <= 0) break;
        $a = min($sisa, (float)$inv['sisa']);
        if ($a > 0) { $out[$inv['no_invoice']] = round($a, 2); $sisa -= $a; }
    }
    return $out;
}

/** Ambil invoice pelanggan dengan sisa piutang, urut jatuh tempo (FIFO). */
function otoInvoiceTerbuka(PDO $pdo, string $kodePelanggan, bool $lock = false): array {
    $sql = "SELECT i.no_invoice, i.kode_pelanggan, i.nilai, i.tanggal, i.jatuh_tempo,
                   i.nilai - COALESCE((SELECT SUM(a.jumlah_alokasi) FROM pd_alokasi_penerimaan a WHERE a.no_invoice = i.no_invoice), 0) AS sisa
            FROM pd_invoice i
            WHERE i.kode_pelanggan = ?
            ORDER BY i.jatuh_tempo, i.tanggal, i.no_invoice";
    if ($lock) { $sql .= " FOR UPDATE"; }
    $st = $pdo->prepare($sql);
    $st->execute([$kodePelanggan]);
    return array_values(array_filter($st->fetchAll(PDO::FETCH_ASSOC), fn($r) => (float)$r['sisa'] > 0.009));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'terima_otomatis') {
    try {
        $ref = trim((string)($_POST['referensi_bank'] ?? ''));
        $kodePel = trim((string)($_POST['kode_pelanggan'] ?? ''));
        $pilih = array_values(array_unique(array_filter(array_map('strval', (array)($_POST['no_invoice'] ?? [])))));

        $operatorId = $operatorTetap ? (int)$operatorTetap['id_pengguna'] : (int)($_POST['operator_id'] ?? 0);
        $cekOp = $pdo->prepare("SELECT id_pengguna FROM pd_pengguna WHERE id_pengguna = ? AND peran IN ('Staff Kasir/Keuangan', 'Staff Akuntansi') LIMIT 1");
        $cekOp->execute([$operatorId]);
        if (!$cekOp->fetch()) throw new Exception('Pilih petugas Kasir/Keuangan atau Akuntansi yang valid.');
        if ($ref === '' || $kodePel === '') throw new Exception('Pilih mutasi bank dan pelanggan terlebih dahulu.');
        if (!$pilih) throw new Exception('Pilih minimal satu invoice yang akan dilunasi.');

        $pdo->beginTransaction();

        // 1. Kunci mutasi bank; pastikan belum dipakai penerimaan kas lain.
        $st = $pdo->prepare("SELECT * FROM pd_mutasi_bank WHERE referensi_bank = ? FOR UPDATE");
        $st->execute([$ref]);
        $mutasi = $st->fetch(PDO::FETCH_ASSOC);
        if (!$mutasi) throw new Exception('Mutasi bank tidak ditemukan.');
        if ((float)$mutasi['jumlah'] <= 0) throw new Exception('Hanya mutasi kredit (uang masuk) yang dapat diterima.');
        $dipakai = $pdo->prepare("SELECT 1 FROM pd_penerimaan_kas WHERE referensi_bank = ? LIMIT 1");
        $dipakai->execute([$ref]);
        if ($dipakai->fetch()) throw new Exception('Mutasi bank ini sudah dicatat sebagai penerimaan kas.');

        // 2. Pelanggan & invoice (dikunci).
        $st = $pdo->prepare("SELECT kode_pelanggan FROM pd_pelanggan WHERE kode_pelanggan = ? LIMIT 1");
        $st->execute([$kodePel]);
        if (!$st->fetch()) throw new Exception('Pelanggan tidak ditemukan.');

        $terbuka = otoInvoiceTerbuka($pdo, $kodePel, true);
        $dipilihTerbuka = array_values(array_filter($terbuka, fn($r) => in_array($r['no_invoice'], $pilih, true)));
        if (count($dipilihTerbuka) !== count($pilih)) {
            throw new Exception('Sebagian invoice yang dipilih tidak valid, sudah lunas, atau bukan milik pelanggan ini.');
        }

        // 3. Alokasi FIFO sampai nilai mutasi habis.
        $jumlah = round((float)$mutasi['jumlah'], 2);
        $alokasi = otoAlokasiFifo($dipilihTerbuka, $jumlah);
        $totalAlokasi = array_sum($alokasi);
        if ($totalAlokasi <= 0) throw new Exception('Tidak ada sisa piutang pada invoice yang dipilih.');

        // 4. Penerimaan kas dan peristiwa jurnal.
        $noBukti = 'BKM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $tanggal = $mutasi['tanggal'];
        $st = $pdo->prepare("INSERT INTO pd_penerimaan_kas (no_bukti, tanggal, kode_pelanggan, jumlah, referensi_bank, dicatat_oleh)
            VALUES (?, ?, ?, ?, ?, ?)");
        $st->execute([$noBukti, $tanggal, $kodePel, $jumlah, $ref, $operatorId]);

        siaKirimPeristiwa($pdo, 'PD-KAS', $noBukti, $tanggal,
            [['k' => 'jumlah', 'n' => $jumlah, 'akun' => '1102']], null, $ref,
            'Penerimaan kas pelanggan ' . $noBukti);

        // 5. Alokasi per invoice dan pembaruan status.
        $insAlok = $pdo->prepare("INSERT INTO pd_alokasi_penerimaan (no_bukti, no_invoice, jumlah_alokasi, dialokasi_oleh)
            VALUES (?, ?, ?, ?)");
        $updInv = $pdo->prepare("UPDATE pd_invoice SET status_bayar = ? WHERE no_invoice = ?");
        foreach ($alokasi as $noInv => $nilai) {
            $insAlok->execute([$noBukti, $noInv, $nilai, $operatorId]);
            $sudahBayar = $pdo->prepare("SELECT COALESCE(SUM(jumlah_alokasi),0) FROM pd_alokasi_penerimaan WHERE no_invoice = ?");
            $sudahBayar->execute([$noInv]);
            $total = (float)$sudahBayar->fetchColumn();
            $nilaiInv = (float)$pdo->query("SELECT nilai FROM pd_invoice WHERE no_invoice = " . $pdo->quote($noInv))->fetchColumn();
            $status = $total + 0.009 >= $nilaiInv ? 'Lunas' : 'Sebagian dibayar';
            $updInv->execute([$status, $noInv]);
        }
        $statusKas = $totalAlokasi + 0.009 >= $jumlah ? 'Dialokasikan' : 'Belum dialokasikan';
        $pdo->prepare("UPDATE pd_penerimaan_kas SET status_alokasi = ? WHERE no_bukti = ?")->execute([$statusKas, $noBukti]);

        $pdo->commit();
        $sisaKas = $jumlah - $totalAlokasi;
        $pesan = "Penerimaan {$noBukti} tercatat. Dialokasikan " . otoRp($totalAlokasi) . " ke " . count($alokasi) . " invoice."
            . ($sisaKas > 0.009 ? ' Sisa ' . otoRp($sisaKas) . ' belum dialokasikan dan dapat diatur di Penerimaan Kas.' : '');
        $jenisPesan = 'success';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan = $error->getMessage();
        $jenisPesan = 'error';
    }
}

// Data tampilan
$mutasiBelumDipakai = $pdo->query("
    SELECT mb.referensi_bank, mb.tanggal, mb.keterangan, mb.jumlah
    FROM pd_mutasi_bank mb
    LEFT JOIN pd_penerimaan_kas pk ON pk.referensi_bank = mb.referensi_bank
    WHERE pk.no_bukti IS NULL AND mb.jumlah > 0
    ORDER BY mb.tanggal DESC, mb.referensi_bank")->fetchAll(PDO::FETCH_ASSOC);
$pelanggan = $pdo->query("SELECT kode_pelanggan, nama_pelanggan FROM pd_pelanggan ORDER BY nama_pelanggan")->fetchAll(PDO::FETCH_ASSOC);
$operatorList = $pdo->query("SELECT id_pengguna, nama FROM pd_pengguna WHERE peran IN ('Staff Kasir/Keuangan', 'Staff Akuntansi') ORDER BY nama")->fetchAll(PDO::FETCH_ASSOC);

$pilihRef = trim((string)($_GET['referensi'] ?? ''));
$pilihPel = trim((string)($_GET['pelanggan'] ?? ''));
$mutasiTerpilih = null;
foreach ($mutasiBelumDipakai as $m) if ($m['referensi_bank'] === $pilihRef) $mutasiTerpilih = $m;
$invoiceList = [];
$defaultPilih = [];
if ($mutasiTerpilih && $pilihPel !== '') {
    $invoiceList = otoInvoiceTerbuka($pdo, $pilihPel);
    $defaultPilih = array_keys(otoAlokasiFifo($invoiceList, (float)$mutasiTerpilih['jumlah']));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penerimaan Kas Otomatis | SIA MBR</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="container">
    <h1>Penerimaan Kas Otomatis</h1>
    <p>Pilih mutasi bank kredit, pelanggan, dan invoice. Sistem membuat penerimaan kas, mengalokasikan dana urut jatuh tempo, dan mengirim jurnal PD-KAS dalam satu transaksi.</p>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= $jenisPesan === 'error' ? 'danger' : ($jenisPesan === 'success' ? 'success' : 'info') ?>"><?= otoE($pesan) ?></div>
    <?php endif; ?>

    <section class="panel">
        <h2>1. Pilih mutasi bank dan pelanggan</h2>
        <form method="get" class="filter-row">
            <label>Mutasi bank
                <select name="referensi" required>
                    <option value="">-- pilih mutasi --</option>
                    <?php foreach ($mutasiBelumDipakai as $m): ?>
                        <option value="<?= otoE($m['referensi_bank']) ?>" <?= $m['referensi_bank'] === $pilihRef ? 'selected' : '' ?>>
                            <?= otoE($m['tanggal'] . ' · ' . $m['referensi_bank'] . ' · ' . ($m['keterangan'] ?? '') . ' · ' . otoRp($m['jumlah'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Pelanggan
                <select name="pelanggan" required>
                    <option value="">-- pilih pelanggan --</option>
                    <?php foreach ($pelanggan as $p): ?>
                        <option value="<?= otoE($p['kode_pelanggan']) ?>" <?= $p['kode_pelanggan'] === $pilihPel ? 'selected' : '' ?>>
                            <?= otoE($p['kode_pelanggan'] . ' — ' . $p['nama_pelanggan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="button button-secondary" type="submit">Tampilkan Invoice</button>
        </form>
        <?php if (!$mutasiBelumDipakai): ?><p class="muted">Tidak ada mutasi kredit yang belum dicatat.</p><?php endif; ?>
    </section>

    <?php if ($mutasiTerpilih && $pilihPel !== ''): ?>
    <section class="panel">
        <h2>2. Pilih invoice yang dilunasi</h2>
        <p>Jumlah mutasi: <strong><?= otoRp($mutasiTerpilih['jumlah']) ?></strong>. Invoice dicentang otomatis urut jatuh tempo sampai dana habis; Anda dapat mengubah pilihan.</p>
        <?php if (!$invoiceList): ?>
            <p class="muted">Pelanggan ini tidak memiliki invoice dengan sisa piutang.</p>
        <?php else: ?>
        <form method="post">
            <input type="hidden" name="aksi" value="terima_otomatis">
            <input type="hidden" name="referensi_bank" value="<?= otoE($mutasiTerpilih['referensi_bank']) ?>">
            <input type="hidden" name="kode_pelanggan" value="<?= otoE($pilihPel) ?>">
            <?php if (!$operatorTetap): ?>
            <label>Petugas
                <select name="operator_id" required>
                    <option value="">-- pilih petugas --</option>
                    <?php foreach ($operatorList as $op): ?>
                        <option value="<?= (int)$op['id_pengguna'] ?>"><?= otoE($op['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
            <table class="table">
                <thead><tr><th></th><th>No. Invoice</th><th>Tanggal</th><th>Jatuh Tempo</th><th>Sisa Piutang</th></tr></thead>
                <tbody>
                <?php foreach ($invoiceList as $inv): ?>
                    <tr>
                        <td><input type="checkbox" name="no_invoice[]" value="<?= otoE($inv['no_invoice']) ?>" <?= in_array($inv['no_invoice'], $defaultPilih, true) ? 'checked' : '' ?>></td>
                        <td><?= otoE($inv['no_invoice']) ?></td>
                        <td><?= otoE($inv['tanggal']) ?></td>
                        <td><?= otoE($inv['jatuh_tempo']) ?></td>
                        <td><?= otoRp($inv['sisa']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="muted">Jika dana melebihi total sisa invoice yang dipilih, kelebihannya tetap tercatat sebagai penerimaan kas yang belum dialokasikan.</p>
            <button class="button button-primary" type="submit">Catat &amp; Alokasikan</button>
        </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</main>
</body>
</html>
