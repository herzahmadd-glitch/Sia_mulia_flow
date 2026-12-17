<?php
/**
 * Kompatibilitas pemanggil lama ke antrean persetujuan integrasi PostgreSQL.
 * Tidak membuat jurnal langsung: jurnal dibentuk saat Manajer menyetujui dokumen.
 */
require_once __DIR__ . '/integrasi.php';

if (!function_exists('siaKirimPeristiwa')) {
    function siaKirimPeristiwa(PDO $pdo, string $kode, string $referensi, string $tanggal,
        array $komponen, ?int $idUser = null, ?string $referensiBank = null,
        ?string $keterangan = null): array
    {
        $id = siaAjukanIntegrasi(
            $pdo, $kode, $referensi, $tanggal, $komponen,
            (int)($idUser ?? 0), $keterangan, $referensiBank
        );
        return [
            'id_persetujuan' => $id,
            'no_jurnal' => null,
            'status' => 'Menunggu'
        ];
    }
}
