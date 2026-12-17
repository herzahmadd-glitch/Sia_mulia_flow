<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = db();
$user = currentUser();
$role = (string)($user['nama_role'] ?? '');
$isManager = isFullAdmin($user) || stripos($role, 'Manajer') !== false || strtolower((string)($user['username'] ?? '')) === 'manager';
if (!$isManager) { http_response_code(403); exit('Pemetaan persediaan hanya dapat diubah oleh manajer/admin.'); }
$pesan = ''; $tipe = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $pd = trim((string)($_POST['kode_barang_pd'] ?? ''));
    $pr = trim((string)($_POST['id_barang_pr'] ?? ''));
    $faktor = (float)($_POST['konversi_pd_per_pr'] ?? 0);
    $catatan = trim((string)($_POST['catatan_verifikasi'] ?? ''));
    try {
        if ($pd === '' || $pr === '' || $faktor <= 0 || !is_finite($faktor)) throw new RuntimeException('Pilih kedua barang dan isi konversi lebih dari nol.');
        $a = $pdo->prepare('SELECT satuan FROM pd_barang WHERE kode_barang=?'); $a->execute([$pd]); $unitPd = $a->fetchColumn();
        $b = $pdo->prepare('SELECT satuan FROM pr_barang_jadi WHERE id_barang=?'); $b->execute([$pr]); $unitPr = $b->fetchColumn();
        if (!$unitPd || !$unitPr) throw new RuntimeException('Barang tidak ditemukan di salah satu modul.');
        // Satu sumber pemetaan: sia_pemetaan_persediaan (jenis PRODUKSI_KE_PENDAPATAN).
        // id_sumber = barang jadi Produksi, id_tujuan = barang Pendapatan, faktor = satuan Pendapatan per 1 satuan Produksi.
        $q = $pdo->prepare("INSERT INTO sia_pemetaan_persediaan (jenis_integrasi,id_sumber,id_tujuan,faktor_konversi,aktif)
            VALUES ('PRODUKSI_KE_PENDAPATAN',?,?,?,1)
            ON DUPLICATE KEY UPDATE id_tujuan=VALUES(id_tujuan), faktor_konversi=VALUES(faktor_konversi), aktif=1");
        $q->execute([$pr,$pd,$faktor]);
        $pesan = "Pemetaan tersimpan: 1 {$unitPr} Produksi = {$faktor} {$unitPd} Pendapatan.";
    } catch (Throwable $e) { $pesan=$e->getMessage(); $tipe='error'; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'nonaktif') {
    verifyCsrf();
    $mappingId = (int)($_POST['mapping_id'] ?? 0);
    if ($mappingId <= 0) throw new RuntimeException('ID pemetaan tidak valid.');
    $q=$pdo->prepare("UPDATE sia_pemetaan_persediaan SET aktif=FALSE WHERE mapping_id=? AND jenis_integrasi='PRODUKSI_KE_PENDAPATAN'");
    $q->execute([$mappingId]);
    header('Location: pemetaan_persediaan.php'); exit;
}
$pd=$pdo->query('SELECT kode_barang,nama_barang,satuan,stok FROM pd_barang ORDER BY nama_barang')->fetchAll();
$pr=$pdo->query('SELECT id_barang,nama_produk,varian,satuan,stok_saat_ini,hpp_per_unit FROM pr_barang_jadi ORDER BY nama_produk')->fetchAll();
$maps=$pdo->query("SELECT m.mapping_id AS id_pemetaan, m.id_tujuan AS kode_barang_pd, m.id_sumber AS id_barang_pr, m.faktor_konversi AS konversi_pd_per_pr, m.aktif, NULL AS catatan_verifikasi,
    p.nama_barang, p.satuan satuan_pd, r.nama_produk, r.varian, r.satuan satuan_pr
    FROM sia_pemetaan_persediaan m JOIN pd_barang p ON p.kode_barang=m.id_tujuan JOIN pr_barang_jadi r ON r.id_barang=m.id_sumber
    WHERE m.jenis_integrasi='PRODUKSI_KE_PENDAPATAN' ORDER BY m.aktif DESC,p.nama_barang")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><h1>Pemetaan Persediaan Antar Siklus</h1><p>Hubungkan barang Penjualan dengan barang jadi Produksi setelah SKU, varian, dan satuannya diverifikasi.</p></div></div>
<?php if($pesan): ?><div class="alert alert-<?= $tipe==='error'?'danger':'success' ?>"><?= e($pesan) ?></div><?php endif; ?>
<div class="alert alert-warning">Konversi tidak ditebak otomatis. Contoh: bila 1 box produksi berisi 0,160 kg pada modul Pendapatan, masukkan 0,160. Periksa label/kemasan sebelum menyimpan.</div>
<section class="panel"><h2>Tambah / Perbarui Pemetaan</h2>
<form method="post" class="form-grid"><?= csrfField() ?>
<label>Barang Pendapatan<select name="kode_barang_pd" required><option value="">Pilih barang...</option><?php foreach($pd as $x): ?><option value="<?= e($x['kode_barang']) ?>"><?= e($x['kode_barang'].' — '.$x['nama_barang'].' ('.$x['satuan'].')') ?></option><?php endforeach; ?></select></label>
<label>Barang Jadi Produksi<select name="id_barang_pr" required><option value="">Pilih barang...</option><?php foreach($pr as $x): ?><option value="<?= e($x['id_barang']) ?>"><?= e($x['id_barang'].' — '.$x['nama_produk'].' '.($x['varian']??'').' ('.$x['satuan'].')') ?></option><?php endforeach; ?></select></label>
<label>Jumlah satuan Pendapatan untuk 1 satuan Produksi<input name="konversi_pd_per_pr" type="number" min="0.000001" step="0.000001" required placeholder="mis. 0.160000"></label>
<label>Catatan verifikasi<input name="catatan_verifikasi" maxlength="255" placeholder="mis. 1 box = 160 gram"></label>
<div><button class="btn btn-primary" type="submit">Simpan Pemetaan</button></div></form></section>
<section class="panel"><h2>Pemetaan Aktif & Riwayat</h2><div class="table-responsive"><table class="table"><thead><tr><th>Barang Pendapatan</th><th>Barang Produksi</th><th>Konversi</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($maps as $m): ?><tr><td><?= e($m['kode_barang_pd'].' — '.$m['nama_barang'].' ('.$m['satuan_pd'].')') ?></td><td><?= e($m['id_barang_pr'].' — '.$m['nama_produk'].' '.($m['varian']??'').' ('.$m['satuan_pr'].')') ?></td><td><?= e($m['konversi_pd_per_pr']) ?> : 1</td><td><?= $m['aktif']?'Aktif':'Nonaktif' ?></td><td><?= e($m['catatan_verifikasi']??'') ?></td><td><?php if($m['aktif']): ?><form method="post" onsubmit="return confirm('Nonaktifkan pemetaan ini?')"><?= csrfField() ?><input type="hidden" name="aksi" value="nonaktif"><input type="hidden" name="mapping_id" value="<?= (int)$m['id_pemetaan'] ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Nonaktifkan</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$maps): ?><tr><td colspan="6">Belum ada pemetaan. Tambahkan pemetaan terverifikasi di atas.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
