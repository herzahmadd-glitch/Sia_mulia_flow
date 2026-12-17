<?php
/**
 * Jembatan transaksi ke antrean persetujuan akuntansi.
 * Fungsi ini hanya mengajukan dokumen. Jurnal belum dibuat sampai manajer menyetujui.
 */
function siaAjukanIntegrasi(PDO $pdo, string $kode, string $referensi, string $tanggal,
    array $komponen, int $idUser, ?string $keterangan = null, ?string $refBank = null): int {
    $kode = strtoupper(trim($kode));
    $referensi = trim($referensi);
    $tanggalObj = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    if ($kode === '' || $referensi === '' || !$komponen ||
        !$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
        throw new InvalidArgumentException('Data integrasi tidak lengkap.');
    }
    $json = json_encode(array_values($komponen), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    // Aman terhadap dua transaksi yang mengajukan dokumen yang sama secara bersamaan.
    $ins = $pdo->prepare("INSERT INTO ak_persetujuan_integrasi
        (kode_peristiwa,no_referensi,tanggal,keterangan,no_referensi_bank,komponen_json,status,id_user_pengaju)
        VALUES (?,?,?,?,?,?::jsonb,'Menunggu',?)
        ON CONFLICT (kode_peristiwa,no_referensi) DO NOTHING
        RETURNING id_persetujuan_integrasi");
    $ins->execute([$kode,$referensi,$tanggal,$keterangan,$refBank,$json,$idUser ?: null]);
    $id = (int)($ins->fetchColumn() ?: 0);
    $isNew = $id > 0;
    if ($id <= 0) {
        $cek = $pdo->prepare("SELECT id_persetujuan_integrasi,status FROM ak_persetujuan_integrasi
            WHERE kode_peristiwa=? AND no_referensi=? LIMIT 1");
        $cek->execute([$kode,$referensi]);
        $existing = $cek->fetch(PDO::FETCH_ASSOC);
        $id = (int)($existing['id_persetujuan_integrasi'] ?? 0);
        if ($id > 0 && ($existing['status'] ?? '') !== 'Menunggu') {
            throw new RuntimeException(
                'Dokumen '.$kode.' / '.$referensi.' sudah diputuskan dengan status '.
                ($existing['status'] ?? 'tidak diketahui').'; transaksi tidak diajukan ulang.'
            );
        }
    }
    if ($id <= 0) throw new RuntimeException('ID antrean persetujuan integrasi tidak berhasil dibuat.');


    // Notifikasi hanya dikirim saat antrean benar-benar baru dibuat.
    // Pengiriman ulang dokumen yang sama tidak membanjiri manajer.
    if ($isNew) {
    $notif = $pdo->prepare("INSERT INTO ak_notifikasi (id_user_penerima,judul,pesan,jenis,no_referensi)
        SELECT p.id_user,'Persetujuan integrasi menunggu',?, 'Peringatan', ?
        FROM ak_pengguna p JOIN ak_role r ON r.id_role=p.id_role
        WHERE LOWER(CAST(p.status_aktif AS TEXT)) IN ('1','true','t')
          AND (r.nama_role LIKE '%Manajer Keuangan%' OR LOWER(p.username) IN ('manager','admin'))");
    $notif->execute(["Dokumen {$kode} / {$referensi} menunggu persetujuan manajer sebelum dijurnal.",$referensi]);
    }
    return $id;
}


/** Ambil pemetaan barang yang sudah diverifikasi; tidak pernah menebak berdasarkan nama. */
function siaAmbilPemetaanPersediaan(PDO $pdo, string $kodePd): ?array {
    $q = $pdo->prepare("SELECT m.*, p.nama_barang, p.satuan AS satuan_pd,
                               r.nama_produk, r.satuan AS satuan_pr, r.stok_saat_ini, r.hpp_per_unit
                        FROM ak_pemetaan_persediaan m
                        JOIN pd_barang p ON p.kode_barang=m.kode_barang_pd
                        JOIN pr_barang_jadi r ON r.id_barang=m.id_barang_pr
                        WHERE m.kode_barang_pd=? AND m.aktif IS TRUE LIMIT 1");
    $q->execute([$kodePd]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
