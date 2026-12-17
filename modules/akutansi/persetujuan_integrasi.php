<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = db();
$user = currentUser();
$role = (string)($user['nama_role'] ?? '');
$isManager = isFullAdmin($user) || stripos($role, 'Manajer Keuangan') !== false || in_array(strtolower((string)($user['username'] ?? '')), ['manager','admin'], true);
if (!$isManager) { http_response_code(403); exit('Halaman ini hanya dapat diakses Manajer Keuangan & Akuntansi.'); }
$pesan = ''; $tipe = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $catatan = trim((string)($_POST['catatan'] ?? ''));
    try {
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT * FROM ak_persetujuan_integrasi WHERE id_persetujuan_integrasi=? FOR UPDATE');
        $q->execute([$id]); $item = $q->fetch(PDO::FETCH_ASSOC);
        if (!$item || $item['status'] !== 'Menunggu') throw new RuntimeException('Dokumen tidak ditemukan atau sudah diputuskan.');
        if ($aksi === 'tolak') {
            if ($catatan === '') throw new RuntimeException('Alasan penolakan wajib diisi.');
            $u = $pdo->prepare("UPDATE ak_persetujuan_integrasi SET status='Ditolak',id_user_penyetuju=?,catatan_penyetuju=?,decided_at=NOW() WHERE id_persetujuan_integrasi=?");
            $u->execute([(int)$user['id_user'],$catatan,$id]);
            $pesan = 'Dokumen ditolak. Tidak ada jurnal yang dibuat.';
        } elseif ($aksi === 'setujui') {
            // Biaya produksi harus dijurnal lebih dahulu sebelum pemindahan HPP.
            if ($item['kode_peristiwa'] === 'PR-HPP') {
                $dep = $pdo->prepare("SELECT status FROM ak_persetujuan_integrasi WHERE kode_peristiwa='PR-BIAYA' AND no_referensi=? LIMIT 1");
                $dep->execute([$item['no_referensi']]);
                if ($dep->fetchColumn() !== 'Disetujui') throw new RuntimeException('Setujui PR-BIAYA untuk perintah produksi ini terlebih dahulu.');
            }
            // Status disetujui di dalam transaksi yang sama; prosedur SQL memeriksa bukti ini.
            $mark = $pdo->prepare("UPDATE ak_persetujuan_integrasi SET status='Disetujui',id_user_penyetuju=?,catatan_penyetuju=?,decided_at=NOW() WHERE id_persetujuan_integrasi=?");
            $mark->execute([(int)$user['id_user'],$catatan,$id]);
            $komponen = json_decode($item['komponen_json'], true, 512, JSON_THROW_ON_ERROR);
            $call = $pdo->prepare('CALL sp_terima_peristiwa(?,?,?,?,?,?,?,@sia_no_jurnal,@sia_status)');
            $call->execute([$item['kode_peristiwa'],$item['no_referensi'],$item['tanggal'],json_encode($komponen,JSON_UNESCAPED_UNICODE),(int)$item['id_user_pengaju'],$item['no_referensi_bank'],$item['keterangan']]);
            do { if ($call->columnCount()) $call->fetchAll(PDO::FETCH_ASSOC); } while ($call->nextRowset());
            $result = $pdo->query('SELECT @sia_no_jurnal AS no_jurnal,@sia_status AS status')->fetch(PDO::FETCH_ASSOC);
            if (($result['status'] ?? '') !== 'Berhasil' || empty($result['no_jurnal'])) {
                $err = 'Prosedur jurnal tidak berhasil memproses dokumen. Periksa antrean jurnal.';
                $u = $pdo->prepare("UPDATE ak_persetujuan_integrasi SET status='Gagal',id_user_penyetuju=?,catatan_penyetuju=?,pesan_error=?,decided_at=NOW() WHERE id_persetujuan_integrasi=?");
                $u->execute([(int)$user['id_user'],$catatan,$err,$id]);
                $pesan = $err; $tipe = 'warning';
            } else {
                $u = $pdo->prepare("UPDATE ak_persetujuan_integrasi SET status='Disetujui',id_user_penyetuju=?,catatan_penyetuju=?,no_jurnal=?,decided_at=NOW() WHERE id_persetujuan_integrasi=?");
                $u->execute([(int)$user['id_user'],$catatan,$result['no_jurnal'],$id]);
                if ($item['kode_peristiwa'] === 'PR-HPP') {
                    $up = $pdo->prepare("UPDATE pr_hpp_produksi SET no_jurnal=?,status_persediaan='Sudah Dipindah' WHERE no_perintah=?");
                    $up->execute([$result['no_jurnal'],$item['no_referensi']]);
                }
                if (in_array($item['kode_peristiwa'], ['UM-BANK-BEBAN','UM-BANK-BUNGA'], true) && str_starts_with($item['no_referensi'], 'MB-')) {
                    $mutationId = (int)substr($item['no_referensi'], 3);
                    $up = $pdo->prepare("UPDATE ak_mutasi_bank SET status_cocok='Cocok',no_jurnal=? WHERE id_mutasi_bank=?");
                    $up->execute([$result['no_jurnal'],$mutationId]);
                }
                $pesan = 'Disetujui. Jurnal '.$result['no_jurnal'].' berhasil dibentuk dan diposting.';
            }
        } else throw new RuntimeException('Aksi tidak dikenal.');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pesan = $e->getMessage(); $tipe = 'danger';
    }
}
$items = $pdo->query("SELECT a.*, p.nama_lengkap AS pengaju, u.nama_lengkap AS penyetuju
 FROM ak_persetujuan_integrasi a LEFT JOIN ak_pengguna p ON p.id_user=a.id_user_pengaju
 LEFT JOIN ak_pengguna u ON u.id_user=a.id_user_penyetuju
 ORDER BY CASE a.status WHEN 'Menunggu' THEN 1 WHEN 'Gagal' THEN 2 WHEN 'Disetujui' THEN 3 WHEN 'Ditolak' THEN 4 ELSE 5 END, a.created_at DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC);
$pageTitle = 'Persetujuan Integrasi'; $activePage = 'persetujuan_integrasi.php';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-4"><div><h1 class="page-header-title">Persetujuan Integrasi Antarsiklus</h1><div class="page-header-sub">Jurnal otomatis hanya dibuat setelah keputusan manajer.</div></div></div>
<?php if ($pesan): ?><div class="alert alert-<?= e($tipe) ?>"><?= e($pesan) ?></div><?php endif; ?>
<div class="panel-card"><div class="panel-title">Antrean Dokumen</div><div class="table-responsive"><table class="table-mbr"><thead><tr><th>Tanggal</th><th>Peristiwa</th><th>Referensi</th><th>Keterangan</th><th>Pengaju</th><th>Status</th><th>Jurnal</th><th>Keputusan</th></tr></thead><tbody>
<?php foreach ($items as $it): ?><tr><td><?= e($it['tanggal']) ?></td><td><strong><?= e($it['kode_peristiwa']) ?></strong></td><td><?= e($it['no_referensi']) ?></td><td><?= e($it['keterangan'] ?? '-') ?></td><td><?= e($it['pengaju'] ?? 'Sistem') ?></td><td><?= e($it['status']) ?><?php if ($it['pesan_error']): ?><small class="d-block text-danger"><?= e($it['pesan_error']) ?></small><?php endif; ?></td><td><?= e($it['no_jurnal'] ?? '-') ?></td><td>
<?php if ($it['status'] === 'Menunggu'): ?><form method="post" class="d-grid gap-2"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$it['id_persetujuan_integrasi'] ?>"><input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan (wajib jika menolak)"><div class="d-flex gap-1"><button class="btn btn-sm btn-success" name="aksi" value="setujui">Setujui</button><button class="btn btn-sm btn-outline-danger" name="aksi" value="tolak" onclick="return confirm('Tolak dokumen ini?')">Tolak</button></div></form><?php else: ?><small><?= e($it['penyetuju'] ?? '-') ?><br><?= e($it['catatan_penyetuju'] ?? '') ?></small><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="8">Belum ada dokumen integrasi.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
