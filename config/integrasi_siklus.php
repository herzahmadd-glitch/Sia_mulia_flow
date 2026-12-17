<?php
/**
 * Jembatan transaksi siklus ke mesin jurnal terpusat MuliaFlow.
 * Panggil dalam transaksi database yang sama agar dokumen sumber dan antrean
 * jurnal tersimpan/rollback secara atomik.
 */
function siaKirimPeristiwa(PDO $pdo, string $kode, string $referensi, string $tanggal,
    array $komponen, ?int $idUser = null, ?string $referensiBank = null,
    ?string $keterangan = null): array
{
    if (!preg_match('/^[A-Z0-9-]{1,30}$/', $referensi)) {
        throw new InvalidArgumentException('Referensi dokumen integrasi tidak valid.');
    }
    $json = json_encode($komponen, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $stmt = $pdo->prepare(
        'CALL sp_terima_peristiwa(?, ?, ?, ?, ?, ?, ?, @sia_no_jurnal, @sia_status)'
    );
    $stmt->execute([$kode, $referensi, $tanggal, $json, $idUser, $referensiBank, $keterangan]);
    while ($stmt->nextRowset()) {}
    $stmt->closeCursor();
    $result = $pdo->query('SELECT @sia_no_jurnal AS no_jurnal, @sia_status AS status')->fetch(PDO::FETCH_ASSOC);
    if (!$result || $result['status'] !== 'Berhasil' || empty($result['no_jurnal'])) {
        throw new RuntimeException('Sinkronisasi jurnal ' . $kode . ' gagal diproses.');
    }
    return $result;
}
