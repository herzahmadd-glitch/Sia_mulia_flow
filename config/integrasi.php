<?php
/**
 * Jembatan transaksi ke antrean persetujuan akuntansi.
 * Fungsi ini hanya mengajukan dokumen. Jurnal belum dibuat sampai manajer menyetujui.
 */
function siaAjukanIntegrasi(PDO $pdo, string $kode, string $referensi, string $tanggal,
    array $komponen, int $idUser, ?string $keterangan = null, ?string $refBank = null): int {
    $kode = strtoupper(trim($kode));
    $referensi = trim($referensi);
    if ($kode === '' || $referensi === '' || !$komponen) {
        throw new InvalidArgumentException('Data integrasi tidak lengkap.');
    }
    $cek = $pdo->prepare("SELECT id_persetujuan_integrasi, status FROM ak_persetujuan_integrasi WHERE kode_peristiwa=? AND no_referensi=? LIMIT 1");
    $cek->execute([$kode, $referensi]);
    $lama = $cek->fetch(PDO::FETCH_ASSOC);
    if ($lama) return (int)$lama['id_persetujuan_integrasi'];

    $json = json_encode(array_values($komponen), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    // RETURNING adalah cara aman mengambil ID pada PostgreSQL/Supabase.
    $ins = $pdo->prepare("INSERT INTO ak_persetujuan_integrasi
        (kode_peristiwa,no_referensi,tanggal,keterangan,no_referensi_bank,komponen_json,status,id_user_pengaju)
        VALUES (?,?,?,?,?,?,'Menunggu',?) RETURNING id_persetujuan_integrasi");
    $ins->execute([$kode,$referensi,$tanggal,$keterangan,$refBank,$json,$idUser ?: null]);
    $id = (int)$ins->fetchColumn();
    if ($id <= 0) throw new RuntimeException('ID antrean persetujuan integrasi tidak berhasil dibuat.');

    // Beri notifikasi hanya kepada Manajer Keuangan & Akuntansi aktif.
    $notif = $pdo->prepare("INSERT INTO ak_notifikasi (id_user_penerima,judul,pesan,jenis,no_referensi)
        SELECT p.id_user,'Persetujuan integrasi menunggu',?, 'Peringatan', ?
        FROM ak_pengguna p JOIN ak_role r ON r.id_role=p.id_role
        WHERE p.status_aktif=1 AND (r.nama_role LIKE '%Manajer Keuangan%' OR LOWER(p.username) IN ('manager','admin'))");
    $notif->execute(["Dokumen {$kode} / {$referensi} menunggu persetujuan manajer sebelum dijurnal.",$referensi]);
    return $id;
}


/** Ambil pemetaan barang yang sudah diverifikasi; tidak pernah menebak berdasarkan nama. */
function siaAmbilPemetaanPersediaan(PDO $pdo, string $kodePd): ?array {
    $q = $pdo->prepare("SELECT m.*, p.nama_barang, p.satuan AS satuan_pd,
                               r.nama_produk, r.satuan AS satuan_pr, r.stok_saat_ini, r.hpp_per_unit
                        FROM ak_pemetaan_persediaan m
                        JOIN pd_barang p ON p.kode_barang=m.kode_barang_pd
                        JOIN pr_barang_jadi r ON r.id_barang=m.id_barang_pr
                        WHERE m.kode_barang_pd=? AND m.aktif=1 LIMIT 1");
    $q->execute([$kodePd]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
