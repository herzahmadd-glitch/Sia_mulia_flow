<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'produksi';
require_once __DIR__ . '/../../../../config/guard.php';
$pdo = getPDO();
$flash = flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'save_purchase_map') {
            $source = (string)($_POST['pg_item_id'] ?? '');
            $target = trim((string)($_POST['pr_material_id'] ?? ''));
            $factor = (float)($_POST['factor'] ?? 0);
            if ($source === '' || !ctype_digit($source) || $target === '' || !is_finite($factor) || $factor <= 0) {
                throw new RuntimeException('Pilih item pembelian, bahan baku produksi, dan faktor konversi yang valid.');
            }
            $q=$pdo->prepare("SELECT item_id FROM pg_items WHERE item_id=? AND LOWER(CAST(is_active AS TEXT)) IN ('1','t','true')"); $q->execute([(int)$source]);
            if (!$q->fetchColumn()) throw new RuntimeException('Item pada Siklus Pengeluaran tidak ditemukan/aktif.');
            $q=$pdo->prepare('SELECT id_bahan FROM pr_bahan_baku WHERE id_bahan=? AND status_aktif = 1'); $q->execute([$target]);
            if (!$q->fetchColumn()) throw new RuntimeException('Bahan baku pada Siklus Produksi tidak ditemukan/aktif.');
            $q=$pdo->prepare("INSERT INTO sia_pemetaan_persediaan (jenis_integrasi,id_sumber,id_tujuan,faktor_konversi,aktif) VALUES ('PEMBELIAN_KE_PRODUKSI',?,?,?,1) ON CONFLICT (jenis_integrasi,id_sumber) DO UPDATE SET id_tujuan=EXCLUDED.id_tujuan, faktor_konversi=EXCLUDED.faktor_konversi, aktif=TRUE");
            $q->execute([$source,$target,$factor]);
            flash('Pemetaan Pengeluaran → Produksi berhasil disimpan.');
        } elseif ($action === 'save_sales_map') {
            $source=trim((string)($_POST['pr_product_id'] ?? ''));
            $target=trim((string)($_POST['pd_product_code'] ?? ''));
            $factor=(float)($_POST['factor'] ?? 0);
            if ($source==='' || $target==='' || !is_finite($factor) || $factor<=0) throw new RuntimeException('Pilih produk Produksi, barang Pendapatan, dan faktor konversi yang valid.');
            $q=$pdo->prepare('SELECT id_barang FROM pr_barang_jadi WHERE id_barang=? AND status_aktif = 1'); $q->execute([$source]);
            if (!$q->fetchColumn()) throw new RuntimeException('Produk pada Siklus Produksi tidak ditemukan/aktif.');
            $q=$pdo->prepare('SELECT kode_barang FROM pd_barang WHERE kode_barang=?'); $q->execute([$target]);
            if (!$q->fetchColumn()) throw new RuntimeException('Barang pada Siklus Pendapatan tidak ditemukan.');
            $q=$pdo->prepare("INSERT INTO sia_pemetaan_persediaan (jenis_integrasi,id_sumber,id_tujuan,faktor_konversi,aktif) VALUES ('PRODUKSI_KE_PENDAPATAN',?,?,?,1) ON CONFLICT (jenis_integrasi,id_sumber) DO UPDATE SET id_tujuan=EXCLUDED.id_tujuan, faktor_konversi=EXCLUDED.faktor_konversi, aktif=TRUE");
            $q->execute([$source,$target,$factor]);
            flash('Pemetaan Produksi → Pendapatan berhasil disimpan.');
        } elseif ($action === 'delete_map') {
            $id=(int)($_POST['mapping_id'] ?? 0);
            if (!$id) throw new RuntimeException('Pemetaan tidak valid.');
            $q=$pdo->prepare('UPDATE sia_pemetaan_persediaan SET aktif=FALSE, diubah_pada=CURRENT_TIMESTAMP WHERE mapping_id=?');
            $q->execute([$id]);
            flash('Pemetaan dinonaktifkan. Riwayat konfigurasi tetap tersimpan.');
        }
    } catch (Throwable $e) {
        flash($e->getMessage(),'error');
    }
    header('Location: index.php?page=integrasi-persediaan'); exit;
}

$pgItems=$pdo->query("SELECT item_id,item_code,item_name,unit FROM pg_items WHERE LOWER(CAST(is_active AS TEXT)) IN ('1','t','true') ORDER BY item_name")->fetchAll();
$prMaterials=$pdo->query("SELECT id_bahan,nama_bahan,satuan FROM pr_bahan_baku WHERE status_aktif = 1 ORDER BY nama_bahan")->fetchAll();
$prProducts=$pdo->query("SELECT id_barang,nama_produk,varian,satuan FROM pr_barang_jadi WHERE status_aktif = 1 ORDER BY nama_produk")->fetchAll();
$pdProducts=$pdo->query("SELECT kode_barang,nama_barang,satuan FROM pd_barang ORDER BY nama_barang")->fetchAll();
$maps=$pdo->query("SELECT * FROM sia_pemetaan_persediaan ORDER BY aktif DESC,jenis_integrasi,id_sumber")->fetchAll();
$pgById=[]; foreach($pgItems as $r) $pgById[(string)$r['item_id']]=$r;
$prMatById=[]; foreach($prMaterials as $r) $prMatById[$r['id_bahan']]=$r;
$prProdById=[]; foreach($prProducts as $r) $prProdById[$r['id_barang']]=$r;
$pdById=[]; foreach($pdProducts as $r) $pdById[$r['kode_barang']]=$r;
?>
<div class="welcome-row"><div><p class="eyebrow">MULIAFLOW / KONFIGURASI LINTAS SIKLUS</p><h1>Integrasi Persediaan</h1><p class="muted">Hubungkan master barang antar-modul. Pemetaan harus ditetapkan secara eksplisit; sistem tidak mencocokkan barang hanya berdasarkan nama.</p></div></div>
<?php if($flash): ?><div class="alert alert-<?= $flash['type']==='error'?'error':'success' ?>"><?= h($flash['message']) ?></div><?php endif; ?>
<section class="panel master-form-panel"><div class="panel-heading"><div><h2>1. Pengeluaran → Produksi</h2><p>Barang pembelian yang lolos QC akan menambah stok bahan baku Produksi.</p></div></div>
<?php if(!$pgItems || !$prMaterials): ?><div class="alert alert-error">Master item Pengeluaran atau bahan baku Produksi masih kosong. Isi master pada masing-masing modul sebelum membuat pemetaan.</div><?php endif; ?>
<form method="post"><?= csrfField() ?><input type="hidden" name="action" value="save_purchase_map"><div class="form-grid">
<label class="form-field"><span>Item Siklus Pengeluaran</span><select class="form-control" name="pg_item_id" required><option value="">Pilih item pembelian</option><?php foreach($pgItems as $r): ?><option value="<?= h($r['item_id']) ?>"><?= h($r['item_code'].' — '.$r['item_name'].' ('.$r['unit'].')') ?></option><?php endforeach; ?></select></label>
<label class="form-field"><span>Bahan Baku Siklus Produksi</span><select class="form-control" name="pr_material_id" required><option value="">Pilih bahan baku</option><?php foreach($prMaterials as $r): ?><option value="<?= h($r['id_bahan']) ?>"><?= h($r['id_bahan'].' — '.$r['nama_bahan'].' ('.$r['satuan'].')') ?></option><?php endforeach; ?></select></label>
<label class="form-field"><span>Faktor konversi</span><input class="form-control" type="number" name="factor" min="0.000001" step="0.000001" value="1" required><small>Unit bahan Produksi untuk setiap 1 unit item Pengeluaran.</small></label></div><div class="form-actions"><button class="button button-primary" type="submit">Simpan Pemetaan</button></div></form></section>
<section class="panel master-form-panel"><div class="panel-heading"><div><h2>2. Produksi → Pendapatan</h2><p>Barang jadi yang disetujui Manajer Produksi akan menambah stok barang yang tersedia untuk Sales Order.</p></div></div>
<?php if(!$prProducts || !$pdProducts): ?><div class="alert alert-error">Master barang jadi Produksi atau barang Pendapatan masih kosong. Isi master sebelum membuat pemetaan.</div><?php endif; ?>
<form method="post"><?= csrfField() ?><input type="hidden" name="action" value="save_sales_map"><div class="form-grid">
<label class="form-field"><span>Produk Siklus Produksi</span><select class="form-control" name="pr_product_id" required><option value="">Pilih barang jadi</option><?php foreach($prProducts as $r): ?><option value="<?= h($r['id_barang']) ?>"><?= h($r['id_barang'].' — '.$r['nama_produk'].' '.($r['varian']??'').' ('.$r['satuan'].')') ?></option><?php endforeach; ?></select></label>
<label class="form-field"><span>Barang Siklus Pendapatan</span><select class="form-control" name="pd_product_code" required><option value="">Pilih barang penjualan</option><?php foreach($pdProducts as $r): ?><option value="<?= h($r['kode_barang']) ?>"><?= h($r['kode_barang'].' — '.$r['nama_barang'].' ('.$r['satuan'].')') ?></option><?php endforeach; ?></select></label>
<label class="form-field"><span>Faktor konversi</span><input class="form-control" type="number" name="factor" min="0.000001" step="0.000001" value="1" required><small>Unit barang Pendapatan untuk setiap 1 unit barang Produksi.</small></label></div><div class="form-actions"><button class="button button-primary" type="submit">Simpan Pemetaan</button></div></form></section>
<section class="panel table-panel"><div class="panel-heading"><div><h2>Pemetaan Persediaan</h2><p><?= count(array_filter($maps, static fn($m) => !empty($m['aktif']))) ?> pemetaan aktif; pemetaan nonaktif tetap tersimpan sebagai riwayat.</p></div></div><div class="table-wrap"><table class="master-table"><thead><tr><th>Alur</th><th>Barang Sumber</th><th>Barang Tujuan</th><th>Faktor</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$maps): ?><tr><td colspan="6" class="empty-cell">Belum ada pemetaan. Buat pemetaan di atas agar sinkronisasi stok dapat berjalan.</td></tr><?php endif; ?>
<?php foreach($maps as $m): $purchase=$m['jenis_integrasi']==='PEMBELIAN_KE_PRODUKSI'; $src=$purchase?($pgById[$m['id_sumber']]['item_name']??'Item #'.$m['id_sumber']):($prProdById[$m['id_sumber']]['nama_produk']??$m['id_sumber']); $dst=$purchase?($prMatById[$m['id_tujuan']]['nama_bahan']??$m['id_tujuan']):($pdById[$m['id_tujuan']]['nama_barang']??$m['id_tujuan']); ?>
<tr><td><?= $purchase?'Pengeluaran → Produksi':'Produksi → Pendapatan' ?></td><td><?= h($m['id_sumber'].' — '.$src) ?></td><td><?= h($m['id_tujuan'].' — '.$dst) ?></td><td><?= h($m['faktor_konversi']) ?></td><td><?= !empty($m['aktif']) ? 'Aktif' : 'Nonaktif' ?></td><td><?php if (!empty($m['aktif'])): ?><form method="post" onsubmit="return confirm('Nonaktifkan pemetaan ini?')"><?= csrfField() ?><input type="hidden" name="action" value="delete_map"><input type="hidden" name="mapping_id" value="<?= (int)$m['mapping_id'] ?>"><button type="submit" class="button button-secondary">Nonaktifkan</button></form><?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></section>
