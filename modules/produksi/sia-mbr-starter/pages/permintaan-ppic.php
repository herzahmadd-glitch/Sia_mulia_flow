<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'produksi';
require_once __DIR__ . '/../../../../config/guard.php';
$pdo = getPDO();
$flashData = flash();
$userActive = function_exists('currentUser') ? currentUser() : ($user ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'allocate_existing') {
    try {
        verifyCsrf();
        $queueId = (int)($_POST['queue_id'] ?? 0);
        $noPerintah = trim($_POST['no_perintah'] ?? '');
        $qtyAlokasi = filter_var($_POST['qty_alokasi'] ?? null, FILTER_VALIDATE_FLOAT);
        $uid = (int)($userActive['id_user'] ?? ($user['id_user'] ?? 0));
        if ($queueId <= 0 || $noPerintah === '' || $qtyAlokasi === false || $qtyAlokasi <= 0 || $uid <= 0) {
            throw new RuntimeException('Pilih permintaan, perintah produksi, dan jumlah alokasi yang valid.');
        }
        $pdo->beginTransaction();
        $q = $pdo->prepare("SELECT * FROM sia_permintaan_produksi_so WHERE id=? FOR UPDATE");
        $q->execute([$queueId]);
        $request = $q->fetch(PDO::FETCH_ASSOC);
        if (!$request || empty($request['id_barang_produksi'])) {
            throw new RuntimeException('Permintaan PPIC tidak ditemukan atau produk belum dipetakan.');
        }
        // Permintaan yang SO-nya sudah dikirim tidak boleh menerima alokasi baru.
        // Stok penjualan sudah dikurangi saat Surat Jalan berubah menjadi Dikirim.
        $soState = $pdo->prepare("SELECT status FROM pd_sales_order WHERE no_so=? FOR UPDATE");
        $soState->execute([$request['no_so']]);
        $soStatus = $soState->fetchColumn();
        $shipped = $pdo->prepare("SELECT 1 FROM pd_surat_jalan WHERE no_so=? AND status IN ('Dikirim','Diterima') LIMIT 1");
        $shipped->execute([$request['no_so']]);
        if (!in_array($soStatus, ['Disetujui', 'Pending'], true) || $shipped->fetchColumn()) {
            throw new RuntimeException('SO sudah dikirim atau tidak lagi aktif. Alokasi produksi baru tidak diizinkan.');
        }
        if (!in_array($request['status'], ['PERLU_PPIC', 'PERINTAH_DIBUAT'], true)) {
            throw new RuntimeException('Status permintaan ini tidak mengizinkan penambahan alokasi.');
        }
        $factor = (float)($request['faktor_konversi'] ?? 0);
        if ($factor <= 0) {
            throw new RuntimeException('Faktor konversi permintaan tidak valid.');
        }
        $maxRequestQty = (int)ceil((float)$request['qty_kebutuhan_produksi'] / $factor);
        $sumRequest = $pdo->prepare("SELECT COALESCE(SUM(qty_alokasi),0) FROM sia_alokasi_produksi_so WHERE id_permintaan=?");
        $sumRequest->execute([$queueId]);
        $alreadyAllocated = (float)$sumRequest->fetchColumn();
        if ($alreadyAllocated + $qtyAlokasi > $maxRequestQty + 0.0005) {
            throw new RuntimeException('Alokasi melebihi kebutuhan produksi untuk Sales Order ini. Sisa alokasi: ' . max(0, $maxRequestQty - $alreadyAllocated));
        }
        // Kunci satu perintah produksi, lalu validasi keberadaan, produk, dan statusnya.
        $orderQ = $pdo->prepare(
            "SELECT no_perintah, id_barang, status_persetujuan
             FROM pr_perintah_produksi
             WHERE no_perintah = ?
             FOR UPDATE"
        );
        $orderQ->execute([$noPerintah]);
        $order = $orderQ->fetch(PDO::FETCH_ASSOC);

        $orderNotFound = !$order;
        $wrongProduct = $order && (string)$order['id_barang'] !== (string)$request['id_barang_produksi'];
        $rejectedOrder = $order && ($order['status_persetujuan'] ?? '') === 'Ditolak';
        if ($orderNotFound || $wrongProduct || $rejectedOrder) {
            throw new RuntimeException(
                'Perintah produksi tidak ditemukan, ditolak, atau produknya tidak cocok dengan permintaan SO.'
            );
        }
        $exists = $pdo->prepare("SELECT 1 FROM sia_alokasi_produksi_so WHERE id_permintaan=? AND no_perintah=?");
        $exists->execute([$queueId,$noPerintah]);
        if ($exists->fetchColumn()) {
            throw new RuntimeException('Perintah produksi ini sudah dialokasikan ke permintaan SO tersebut.');
        }
        $ins = $pdo->prepare("INSERT INTO sia_alokasi_produksi_so (id_permintaan,no_perintah,qty_alokasi,dibuat_oleh) VALUES (?,?,?,?)");
        $ins->execute([$queueId,$noPerintah,$qtyAlokasi,$uid]);
        $upd = $pdo->prepare("UPDATE sia_permintaan_produksi_so SET status='PERINTAH_DIBUAT', no_perintah=COALESCE(no_perintah,?), diperbarui_pada=CURRENT_TIMESTAMP WHERE id=?");
        $upd->execute([$noPerintah,$queueId]);
        $pdo->commit();
        flash("Alokasi {$qtyAlokasi} unit dari {$noPerintah} berhasil ditambahkan ke {$request['no_so']}.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash($e->getMessage(), 'error');
    }
    header('Location: index.php?page=permintaan-ppic'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $queueId = (int)($_POST['queue_id'] ?? 0);
        $start = trim($_POST['tanggal_mulai'] ?? date('Y-m-d'));
        $end = trim($_POST['tanggal_selesai'] ?? date('Y-m-d', strtotime('+2 days')));
        $uid = (int)($userActive['id_user'] ?? ($user['id_user'] ?? 0));
        $d1 = DateTime::createFromFormat('!Y-m-d', $start);
        $d2 = DateTime::createFromFormat('!Y-m-d', $end);
        if ($queueId <= 0 || !$d1 || $d1->format('Y-m-d') !== $start || !$d2 || $d2->format('Y-m-d') !== $end || $end < $start || $uid <= 0) {
            throw new RuntimeException('Data permintaan atau jadwal produksi tidak valid.');
        }
        $pdo->beginTransaction();
        $q = $pdo->prepare("SELECT * FROM sia_permintaan_produksi_so WHERE id=? FOR UPDATE");
        $q->execute([$queueId]);
        $request = $q->fetch(PDO::FETCH_ASSOC);
        if (!$request || $request['status'] !== 'PERLU_PPIC' || empty($request['id_barang_produksi'])) {
            throw new RuntimeException('Permintaan ini tidak lagi membutuhkan perintah produksi atau belum memiliki pemetaan.');
        }
        // Cegah pembuatan perintah dari antrean lama setelah barang SO dikirim.
        $soState = $pdo->prepare("SELECT status FROM pd_sales_order WHERE no_so=? FOR UPDATE");
        $soState->execute([$request['no_so']]);
        $soStatus = $soState->fetchColumn();
        $shipped = $pdo->prepare("SELECT 1 FROM pd_surat_jalan WHERE no_so=? AND status IN ('Dikirim','Diterima') LIMIT 1");
        $shipped->execute([$request['no_so']]);
        if (!in_array($soStatus, ['Disetujui', 'Pending'], true) || $shipped->fetchColumn()) {
            throw new RuntimeException('SO sudah dikirim atau tidak lagi aktif. Perintah produksi baru tidak dapat dibuat.');
        }
        $product = $pdo->prepare("SELECT id_barang FROM pr_barang_jadi WHERE id_barang=? AND status_aktif IS TRUE");
        $product->execute([$request['id_barang_produksi']]);
        if (!$product->fetchColumn()) { throw new RuntimeException('Produk hasil pemetaan tidak ditemukan atau tidak aktif di Produksi.'); }
        $bom = $pdo->prepare("SELECT id_bom FROM pr_bom WHERE id_barang=? AND status_aktif IS TRUE ORDER BY id_bom DESC LIMIT 1");
        $bom->execute([$request['id_barang_produksi']]);
        $bomId = $bom->fetchColumn();
        if (!$bomId) { throw new RuntimeException('Produk belum memiliki BOM aktif. Lengkapi BOM sebelum membuat perintah produksi.'); }
        $factor = (float)$request['faktor_konversi'];
        $qty = (int)ceil(((float)$request['qty_kebutuhan_produksi']) / $factor);
        if ($qty <= 0) { throw new RuntimeException('Kebutuhan produksi sudah tidak valid.'); }
        $prefix = 'PRD-' . date('Ym') . '-';
        $last = $pdo->prepare("SELECT no_perintah FROM pr_perintah_produksi WHERE no_perintah LIKE ? ORDER BY no_perintah DESC LIMIT 1 FOR UPDATE");
        $last->execute([$prefix . '%']);
        $lastNo = $last->fetchColumn();
        $seq = $lastNo ? ((int)substr($lastNo, -4) + 1) : 1;
        $number = $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
        $ins = $pdo->prepare("INSERT INTO pr_perintah_produksi (no_perintah,tanggal,id_barang,id_bom,qty_rencana,tgl_mulai,tgl_selesai_rencana,status_produksi,status_persetujuan,id_user_produksi) VALUES (?,CURRENT_DATE,?,?,?,?,?,'Direncanakan','Belum Diajukan',?)");
        $ins->execute([$number,$request['id_barang_produksi'],$bomId,$qty,$start,$end,$uid]);
        // Catat hubungan perintah produksi dengan baris SO sejak dibuat.
        // Qty alokasi memakai satuan produksi, sama dengan qty_rencana.
        $allocation = $pdo->prepare("INSERT INTO sia_alokasi_produksi_so (id_permintaan,no_perintah,qty_alokasi,dibuat_oleh) VALUES (?,?,?,?)");
        $allocation->execute([$queueId,$number,$qty,$uid]);
        $upd = $pdo->prepare("UPDATE sia_permintaan_produksi_so SET status='PERINTAH_DIBUAT',no_perintah=? WHERE id=? AND status='PERLU_PPIC'");
        $upd->execute([$number,$queueId]);
        if ($upd->rowCount() !== 1) { throw new RuntimeException('Status antrean berubah. Perintah produksi dibatalkan.'); }
        $pdo->commit();
        flash("Perintah produksi {$number} dibuat dari antrean Sales Order. Ajukan persetujuan melalui menu Perintah Produksi.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash($e->getMessage(), 'error');
    }
    header('Location: index.php?page=permintaan-ppic'); exit;
}

$availableOrders = $pdo->query("SELECT pp.no_perintah, pp.id_barang, pp.qty_rencana, j.nama_produk
    FROM pr_perintah_produksi pp
    JOIN pr_barang_jadi j ON j.id_barang=pp.id_barang
    WHERE pp.status_persetujuan <> 'Ditolak'
    ORDER BY pp.no_perintah DESC")->fetchAll(PDO::FETCH_ASSOC);

$rows = $pdo->query("SELECT q.*, so.tanggal, so.status AS status_so, b.nama_barang, b.satuan, j.nama_produk,
    (SELECT string_agg(a.no_perintah || ' (' || a.qty_alokasi::text || ')', ', ' ORDER BY a.no_perintah)
     FROM sia_alokasi_produksi_so a WHERE a.id_permintaan=q.id) AS daftar_alokasi
    FROM sia_permintaan_produksi_so q
    JOIN pd_sales_order so ON so.no_so=q.no_so
    JOIN pd_barang b ON b.kode_barang=q.kode_barang
    LEFT JOIN pr_barang_jadi j ON j.id_barang=q.id_barang_produksi
    ORDER BY CASE q.status WHEN 'PERLU_PPIC' THEN 1 WHEN 'TIDAK_DIPETAKAN' THEN 2 WHEN 'TIDAK_PERLU_PRODUKSI' THEN 3 WHEN 'PERINTAH_DIBUAT' THEN 4 ELSE 5 END, q.dibuat_pada DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="welcome-row"><div><p class="eyebrow">INTEGRASI REVENUE → PRODUCTION</p><h1>Antrean Permintaan PPIC</h1><p class="muted">Kebutuhan produksi dihitung dari Sales Order, stok penjualan, perintah produksi terbuka, dan pemetaan produk. PPIC tetap meninjau sebelum membuat perintah produksi.</p></div></div>
<?php if ($flashData): ?><div class="alert alert-<?= $flashData['type']==='error'?'error':'success' ?>"><?= h($flashData['message']) ?></div><?php endif; ?>
<section class="panel table-panel"><div class="panel-heading"><div><h2>Permintaan dari Sales Order</h2><p>Stok tidak dikurangi saat antrean dibuat. Penerimaan barang jadi tetap menjadi proses yang menambah stok.</p></div></div>
<div class="table-wrap"><table class="master-table"><thead><tr><th>Sales Order</th><th>Produk Penjualan</th><th>Qty Pesanan</th><th>Stok PD</th><th>Produksi Terbuka</th><th>Kebutuhan Produksi</th><th>Produk Produksi</th><th>Alokasi Perintah</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="10" class="empty-cell">Belum ada Sales Order yang masuk antrean PPIC.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr>
<td><strong><?= h($r['no_so']) ?></strong><small class="muted"><?= h($r['tanggal']) ?> · <?= h($r['status_so']) ?></small></td>
<td><?= h($r['nama_barang']) ?> <small class="muted">(<?= h($r['kode_barang']) ?>)</small></td>
<td><?= formatQuantity($r['qty_pesanan']) ?> <?= h($r['satuan']) ?></td>
<td><?= formatQuantity($r['stok_tersedia']) ?></td>
<td><?= formatQuantity($r['qty_perintah_terbuka']) ?></td>
<td><strong><?= formatQuantity($r['qty_kebutuhan_produksi']) ?></strong></td>
<td><?= h($r['nama_produk'] ?: ($r['id_barang_produksi'] ?: 'Belum dipetakan')) ?></td>
<td><?= h($r['daftar_alokasi'] ?: 'Belum ada alokasi') ?></td>
<td><?= h($r['status']) ?></td><td>
<?php if ($r['status']==='PERLU_PPIC'): ?><form method="post" action="index.php?page=permintaan-ppic" class="form-grid" style="min-width:220px"><?= csrfField() ?><input type="hidden" name="queue_id" value="<?= (int)$r['id'] ?>"><label class="form-field"><span>Mulai</span><input class="form-control" type="date" name="tanggal_mulai" value="<?= date('Y-m-d') ?>" required></label><label class="form-field"><span>Selesai</span><input class="form-control" type="date" name="tanggal_selesai" value="<?= date('Y-m-d',strtotime('+2 days')) ?>" required></label><button class="button button-primary" type="submit">Buat Perintah Produksi</button></form>
<?php elseif ($r['status']==='PERINTAH_DIBUAT'): ?>
    <form method="post" action="index.php?page=permintaan-ppic" class="form-grid" style="min-width:230px">
    <?= csrfField() ?><input type="hidden" name="action" value="allocate_existing"><input type="hidden" name="queue_id" value="<?= (int)$r['id'] ?>">
    <label class="form-field"><span>Tambah alokasi perintah</span><select class="form-control" name="no_perintah" required><option value="">-- Pilih perintah --</option>
    <?php foreach ($availableOrders as $ao): if ((string)$ao['id_barang'] !== (string)$r['id_barang_produksi']) continue; ?>
    <option value="<?= h($ao['no_perintah']) ?>"><?= h($ao['no_perintah']) ?> · <?= h($ao['nama_produk']) ?> · rencana <?= formatQuantity($ao['qty_rencana']) ?></option>
    <?php endforeach; ?></select></label>
    <label class="form-field"><span>Qty alokasi (satuan produksi)</span><input class="form-control" type="number" name="qty_alokasi" min="0.001" step="0.001" required></label>
    <button class="button button-secondary" type="submit">Tambah Alokasi</button></form>
    <small class="muted">Alokasi dibatasi trigger berdasarkan kapasitas perintah/QC.</small>
<?php elseif ($r['status']==='TIDAK_DIPETAKAN'): ?>Lengkapi Integrasi Persediaan
<?php else: ?>Stok / produksi terbuka mencukupi<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
