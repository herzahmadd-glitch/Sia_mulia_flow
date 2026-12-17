<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../config/integrasi_siklus.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo = getPDO();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function kembaliPengiriman() {
    header('Location: pengiriman.php');
    exit;
}

function popupPengiriman($type, $title, $message, $primary = 'Mengerti') {
    $_SESSION['sia_popup'] = [
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'primary' => $primary
    ];
}

if (empty($_SESSION['csrf_pengiriman'])) {
    $_SESSION['csrf_pengiriman'] = bin2hex(random_bytes(32));
}

// ==================================================
// PROSES FORM
// ==================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            empty($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_pengiriman'], $_POST['csrf_token'])
        ) {
            throw new Exception('Sesi tidak valid. Silakan muat ulang halaman.');
        }

        $aksi = $_POST['aksi'] ?? '';

        // ------------------------------------------
        // 1. MEMBUAT SURAT JALAN
        // ------------------------------------------

        if ($aksi === 'buat_surat_jalan') {

            $noSO = trim($_POST['no_so'] ?? '');
            $dibuatOleh = (int)($_POST['dibuat_oleh'] ?? 0);

            if ($noSO === '' || $dibuatOleh <= 0) {
                throw new Exception('Pilih Sales Order dan petugas pengiriman.');
            }

            // Validasi petugas
            $cekUser = $pdo->prepare("
                SELECT id_pengguna
                FROM pd_pengguna
                WHERE id_pengguna = ?
            ");

            $cekUser->execute([$dibuatOleh]);

            if (!$cekUser->fetchColumn()) {
                throw new Exception('Petugas pengiriman tidak ditemukan.');
            }

            $pdo->beginTransaction();

            // Kunci Sales Order
            $stmtSO = $pdo->prepare("
                SELECT no_so, status
                FROM pd_sales_order
                WHERE no_so = ?
                FOR UPDATE
            ");

            $stmtSO->execute([$noSO]);
            $salesOrder = $stmtSO->fetch(PDO::FETCH_ASSOC);

            if (!$salesOrder) {
                throw new Exception('Sales Order tidak ditemukan.');
            }

            if ($salesOrder['status'] !== 'Disetujui') {
                throw new Exception(
                    'Sales Order harus berstatus Disetujui sebelum dibuatkan Surat Jalan.'
                );
            }

            // Cegah Surat Jalan ganda untuk SO yang sama
            $cekSJ = $pdo->prepare("
                SELECT no_sj
                FROM pd_surat_jalan
                WHERE no_so = ?
                  AND status <> 'Dibatalkan'
                LIMIT 1
            ");

            $cekSJ->execute([$noSO]);

            if ($cekSJ->fetchColumn()) {
                throw new Exception(
                    'Sales Order ini sudah memiliki Surat Jalan.'
                );
            }

            // Ambil detail barang dan kunci stok
            // Kunci saldo barang. Surat Jalan berstatus Siap kirim menjadi
            // reservasi stok aktif sampai dikirim atau dibatalkan.
            $stmtDetail = $pdo->prepare("
                SELECT
                    sod.kode_barang,
                    SUM(sod.qty) AS qty,
                    b.nama_barang,
                    b.satuan,
                    b.stok,
                    b.harga_standar
                FROM pd_sales_order_detail sod
                INNER JOIN pd_barang b
                    ON b.kode_barang = sod.kode_barang
                WHERE sod.no_so = ?
                GROUP BY sod.kode_barang, b.nama_barang, b.satuan, b.stok, b.harga_standar
                ORDER BY sod.kode_barang
            ");

            $stmtDetail->execute([$noSO]);
            $detailBarang = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
            $detailGrouped = [];
            foreach ($detailBarang as $detailRow) {
                $kode = (string)$detailRow['kode_barang'];
                if (!isset($detailGrouped[$kode])) {
                    $detailGrouped[$kode] = $detailRow;
                    $detailGrouped[$kode]['qty'] = (float)$detailRow['qty'];
                } else {
                    $detailGrouped[$kode]['qty'] += (float)$detailRow['qty'];
                }
            }
            $detailBarang = array_values($detailGrouped);

            // Kunci saldo per kode barang setelah agregasi; PostgreSQL tidak
            // mengizinkan FOR UPDATE pada SELECT yang memakai fungsi agregat.
            // Urutan kode yang konsisten mengurangi risiko deadlock lintas transaksi.
            $stmtLockBarang = $pdo->prepare("
                SELECT kode_barang, stok
                FROM pd_barang
                WHERE kode_barang = ?
                FOR UPDATE
            ");
            foreach ($detailBarang as &$barangLock) {
                $stmtLockBarang->execute([$barangLock['kode_barang']]);
                $stokTerkunci = $stmtLockBarang->fetch(PDO::FETCH_ASSOC);
                if (!$stokTerkunci) {
                    throw new Exception('Data stok barang tidak ditemukan: ' . $barangLock['kode_barang']);
                }
                // Gunakan saldo terbaru setelah lock diperoleh, bukan snapshot sebelum menunggu lock.
                $barangLock['stok'] = (float)$stokTerkunci['stok'];
            }
            unset($barangLock);

            if (count($detailBarang) === 0) {
                throw new Exception('Sales Order belum memiliki detail pd_barang.');
            }

            // Periksa seluruh stok
            foreach ($detailBarang as $barang) {

                $qty = (float)$barang['qty'];
                $stok = (float)$barang['stok'];

                $stmtReservasi = $pdo->prepare("
                    SELECT COALESCE(SUM(sod.qty), 0)
                    FROM pd_surat_jalan sj
                    INNER JOIN pd_sales_order_detail sod ON sod.no_so = sj.no_so
                    WHERE sj.status = 'Siap kirim'
                      AND sod.kode_barang = ?
                ");
                $stmtReservasi->execute([$barang['kode_barang']]);
                $qtyTerreservasi = (float)$stmtReservasi->fetchColumn();
                $tersedia = max(0, $stok - $qtyTerreservasi);

                if ($tersedia + 0.0005 < $qty) {
                    throw new Exception(
                        'Stok bebas ' . $barang['nama_barang'] .
                        ' tidak mencukupi. Dibutuhkan ' .
                        number_format($qty, 3, ',', '.') . ' ' .
                        $barang['satuan'] .
                        ', stok fisik ' . number_format($stok, 3, ',', '.') .
                        ', sudah direservasi ' . number_format($qtyTerreservasi, 3, ',', '.') .
                        ', tersedia ' . number_format($tersedia, 3, ',', '.') . ' ' .
                        $barang['satuan'] . '.'
                    );
                }
            }

            // Buat nomor Surat Jalan
            $prefix = 'SJ-' . date('Ym') . '-';

            $stmtNomor = $pdo->prepare("
                SELECT no_sj
                FROM pd_surat_jalan
                WHERE no_sj LIKE ?
                ORDER BY no_sj DESC
                LIMIT 1
            ");

            $stmtNomor->execute([$prefix . '%']);
            $nomorTerakhir = $stmtNomor->fetchColumn();

            $urutan = 1;

            if ($nomorTerakhir) {
                $angkaTerakhir = (int)substr(
                    $nomorTerakhir,
                    strlen($prefix)
                );

                $urutan = $angkaTerakhir + 1;
            }

            $noSJ = $prefix . str_pad(
                (string)$urutan,
                4,
                '0',
                STR_PAD_LEFT
            );

            // Simpan Surat Jalan
            $stmtSimpan = $pdo->prepare("
                INSERT INTO pd_surat_jalan (
                    no_sj,
                    no_so,
                    status,
                    dibuat_oleh
                ) VALUES (?, ?, 'Siap kirim', ?)
            ");

            $stmtSimpan->execute([
                $noSJ,
                $noSO,
                $dibuatOleh
            ]);

            $pdo->commit();

            popupPengiriman(
                'success',
                'Surat Jalan berhasil dibuat',
                $noSJ . ' berhasil dibuat dan berstatus Siap kirim.',
                'Kembali ke Daftar'
            );

            kembaliPengiriman();
        }

        // ------------------------------------------
        // 2. MENGIRIM BARANG
        // ------------------------------------------

        if ($aksi === 'kirim_barang') {

            $noSJ = trim($_POST['no_sj'] ?? '');

            if ($noSJ === '') {
                throw new Exception('Nomor Surat Jalan tidak ditemukan.');
            }

            $pdo->beginTransaction();

            // Kunci Surat Jalan
            $stmtSJ = $pdo->prepare("
                SELECT no_sj, no_so, status
                FROM pd_surat_jalan
                WHERE no_sj = ?
                FOR UPDATE
            ");

            $stmtSJ->execute([$noSJ]);
            $suratJalan = $stmtSJ->fetch(PDO::FETCH_ASSOC);

            if (!$suratJalan) {
                throw new Exception('Surat Jalan tidak ditemukan.');
            }

            if ($suratJalan['status'] !== 'Siap kirim') {
                throw new Exception(
                    'Barang hanya dapat dikirim jika status Surat Jalan Siap kirim.'
                );
            }

            // Kunci data stok barang
            // Ambil total per barang agar beberapa baris produk yang sama
            // tidak lolos validasi stok secara terpisah.
            $stmtDetail = $pdo->prepare("
                SELECT
                    sod.kode_barang,
                    SUM(sod.qty) AS qty,
                    b.nama_barang,
                    b.satuan,
                    b.stok,
                    b.harga_standar
                FROM pd_sales_order_detail sod
                INNER JOIN pd_barang b
                    ON b.kode_barang = sod.kode_barang
                WHERE sod.no_so = ?
                GROUP BY sod.kode_barang, b.nama_barang, b.satuan, b.stok, b.harga_standar
                ORDER BY sod.kode_barang
            ");

            $stmtDetail->execute([$suratJalan['no_so']]);
            $detailBarang = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
            $detailGrouped = [];
            foreach ($detailBarang as $detailRow) {
                $kode = (string)$detailRow['kode_barang'];
                if (!isset($detailGrouped[$kode])) {
                    $detailGrouped[$kode] = $detailRow;
                    $detailGrouped[$kode]['qty'] = (float)$detailRow['qty'];
                } else {
                    $detailGrouped[$kode]['qty'] += (float)$detailRow['qty'];
                }
            }
            $detailBarang = array_values($detailGrouped);

            // Kunci saldo per kode barang setelah agregasi; PostgreSQL tidak
            // mengizinkan FOR UPDATE pada SELECT yang memakai fungsi agregat.
            // Urutan kode yang konsisten mengurangi risiko deadlock lintas transaksi.
            $stmtLockBarang = $pdo->prepare("
                SELECT kode_barang, stok
                FROM pd_barang
                WHERE kode_barang = ?
                FOR UPDATE
            ");
            foreach ($detailBarang as &$barangLock) {
                $stmtLockBarang->execute([$barangLock['kode_barang']]);
                $stokTerkunci = $stmtLockBarang->fetch(PDO::FETCH_ASSOC);
                if (!$stokTerkunci) {
                    throw new Exception('Data stok barang tidak ditemukan: ' . $barangLock['kode_barang']);
                }
                // Gunakan saldo terbaru setelah lock diperoleh, bukan snapshot sebelum menunggu lock.
                $barangLock['stok'] = (float)$stokTerkunci['stok'];
            }
            unset($barangLock);

            if (count($detailBarang) === 0) {
                throw new Exception('Detail barang pesanan tidak ditemukan.');
            }

            // Periksa semua stok sebelum dikurangi
            foreach ($detailBarang as $barang) {
                // Pastikan stok fisik masih menutup seluruh reservasi aktif,
                // termasuk Surat Jalan yang sedang diproses.
                $stmtReservasi = $pdo->prepare("
                    SELECT COALESCE(SUM(sod.qty), 0)
                    FROM pd_surat_jalan sj
                    INNER JOIN pd_sales_order_detail sod ON sod.no_so = sj.no_so
                    WHERE sj.status = 'Siap kirim'
                      AND sod.kode_barang = ?
                ");
                $stmtReservasi->execute([$barang['kode_barang']]);
                $totalReservasi = (float)$stmtReservasi->fetchColumn();

                if ((float)$barang['stok'] + 0.0005 < $totalReservasi) {
                    throw new Exception(
                        'Stok ' . $barang['nama_barang'] .
                        ' tidak lagi mencukupi seluruh reservasi Surat Jalan. Stok fisik ' .
                        number_format((float)$barang['stok'], 3, ',', '.') .
                        ', total reservasi ' . number_format($totalReservasi, 3, ',', '.') .
                        ' ' . $barang['satuan'] . '. Periksa penyesuaian stok terlebih dahulu.'
                    );
                }
            }

            // Kurangi stok dan bentuk HPP penjualan dari kartu mutasi persediaan.
            // Biaya rata-rata dihitung dari penerimaan produksi yang sudah memiliki HPP final;
            // jika saldo awal lama belum memiliki kartu mutasi, harga_standar dipakai sebagai
            // fallback sementara dan tetap tercatat pada mutasi agar dapat direkonsiliasi.
            $stmtKurangi = $pdo->prepare("
                UPDATE pd_barang
                SET stok = stok - ?
                WHERE kode_barang = ? AND stok >= ?
            ");
            $stmtBiaya = $pdo->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN jenis_mutasi='MASUK_PRODUKSI' THEN kuantitas ELSE 0 END),0) AS qty_masuk,
                    COALESCE(SUM(CASE WHEN jenis_mutasi='MASUK_PRODUKSI' THEN nilai_mutasi ELSE 0 END),0) AS nilai_masuk
                FROM pd_mutasi_persediaan
                WHERE kode_barang = ?
            ");
            $stmtMutasiKeluar = $pdo->prepare("
                INSERT INTO pd_mutasi_persediaan
                    (kode_barang, tanggal, jenis_mutasi, referensi_sumber, kuantitas, harga_satuan, nilai_mutasi)
                VALUES (?, NOW(), 'KELUAR_PENJUALAN', ?, ?, ?, ?)
            ");
            $totalHppPenjualan = 0.0;
            foreach ($detailBarang as $barang) {
                $qty = (float)$barang['qty'];
                $stmtKurangi->execute([$qty, $barang['kode_barang'], $qty]);
                if ($stmtKurangi->rowCount() !== 1) {
                    throw new Exception('Gagal mengurangi stok ' . $barang['nama_barang'] . '.');
                }

                // Jangan kirim barang dari penerimaan produksi yang HPP-nya belum final.
                // PBJ sudah menambah kuantitas tersedia, tetapi biaya harus selesai dihitung dulu.
                $cekHppPending = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM pd_mutasi_persediaan pm
                    JOIN pr_penerimaan_barang_jadi pbj ON pbj.no_pbj=pm.referensi_sumber
                    LEFT JOIN pr_hpp_produksi h ON h.no_perintah=pbj.no_perintah
                    WHERE pm.kode_barang=? AND pm.jenis_mutasi='MASUK_PRODUKSI' AND h.id_hpp IS NULL
                ");
                $cekHppPending->execute([$barang['kode_barang']]);
                if ((int)$cekHppPending->fetchColumn() > 0) {
                    throw new Exception('Pengiriman ' . $barang['nama_barang'] . ' ditahan sampai HPP perintah produksi terkait selesai dihitung.');
                }

                $stmtBiaya->execute([$barang['kode_barang']]);
                $mutasiBiaya = $stmtBiaya->fetch(PDO::FETCH_ASSOC);
                $qtyMasuk = (float)($mutasiBiaya['qty_masuk'] ?? 0);
                $nilaiMasuk = (float)($mutasiBiaya['nilai_masuk'] ?? 0);
                $hargaPokok = $qtyMasuk > 0 ? $nilaiMasuk / $qtyMasuk : (float)$barang['harga_standar'];
                if ($hargaPokok <= 0) {
                    throw new Exception('HPP barang ' . $barang['nama_barang'] . ' belum tersedia. Lengkapi HPP produksi atau harga standar sebelum pengiriman.');
                }
                $nilaiHpp = round($qty * $hargaPokok, 2);
                $stmtMutasiKeluar->execute([$barang['kode_barang'], $noSJ, $qty, round($hargaPokok, 2), $nilaiHpp]);
                $totalHppPenjualan += $nilaiHpp;
            }
            // Perbarui status Surat Jalan
            $stmtUpdate = $pdo->prepare("
                UPDATE pd_surat_jalan
                SET status = 'Dikirim',
                    tgl_kirim = CURDATE()
                WHERE no_sj = ?
                  AND status = 'Siap kirim'
            ");

            $stmtUpdate->execute([$noSJ]);

            if ($stmtUpdate->rowCount() !== 1) {
                throw new Exception('Status pengiriman gagal diperbarui.');
            }

            // Penjualan yang benar-benar dikirim memindahkan nilai persediaan ke HPP.
            // Nomor Surat Jalan menjadi kunci idempotensi PD-HPP.
            if ($totalHppPenjualan > 0) {
                siaKirimPeristiwa(
                    $pdo, 'PD-HPP', $noSJ, date('Y-m-d'),
                    [['k' => 'hpp', 'n' => $totalHppPenjualan]],
                    null,
                    null,
                    'Pengakuan HPP penjualan dari pengiriman ' . $noSJ
                );
            }

            $pdo->commit();

            popupPengiriman(
                'success',
                'Barang berhasil dikirim',
                'Surat Jalan ' . $noSJ .
                ' sudah berstatus Dikirim. Stok barang telah diperbarui.',
                'Lihat hasil'
            );

            kembaliPengiriman();
        }

        // ------------------------------------------
        // 3. KONFIRMASI BARANG DITERIMA
        // ------------------------------------------

        if ($aksi === 'konfirmasi_diterima') {

            $noSJ = trim($_POST['no_sj'] ?? '');

            if ($noSJ === '') {
                throw new Exception('Nomor Surat Jalan tidak ditemukan.');
            }

            $pdo->beginTransaction();

            // Kunci Surat Jalan
            $stmtSJ = $pdo->prepare("
                SELECT no_sj, no_so, status
                FROM pd_surat_jalan
                WHERE no_sj = ?
                FOR UPDATE
            ");

            $stmtSJ->execute([$noSJ]);
            $suratJalan = $stmtSJ->fetch(PDO::FETCH_ASSOC);

            if (!$suratJalan) {
                throw new Exception('Surat Jalan tidak ditemukan.');
            }

            if ($suratJalan['status'] !== 'Dikirim') {
                throw new Exception(
                    'Barang harus berstatus Dikirim sebelum dikonfirmasi diterima.'
                );
            }

            // Update Surat Jalan
            $stmtUpdate = $pdo->prepare("
                UPDATE pd_surat_jalan
                SET status = 'Diterima',
                    tgl_diterima = CURDATE()
                WHERE no_sj = ?
                  AND status = 'Dikirim'
            ");

            $stmtUpdate->execute([$noSJ]);

            if ($stmtUpdate->rowCount() !== 1) {
                throw new Exception('Status penerimaan barang gagal diperbarui.');
            }

            // SO selesai setelah barang diterima
            $stmtSO = $pdo->prepare("
                UPDATE pd_sales_order
                SET status = 'Selesai'
                WHERE no_so = ?
                  AND status = 'Disetujui'
            ");

            $stmtSO->execute([$suratJalan['no_so']]);

            if ($stmtSO->rowCount() !== 1) {
                throw new Exception('Status Sales Order gagal diperbarui.');
            }

            $pdo->commit();

            popupPengiriman(
                'success',
                'Pengiriman berhasil diselesaikan',
                'Surat Jalan ' . $noSJ .
                ' sudah diterima pd_pelanggan. Sales Order sekarang berstatus Selesai.',
                'Lihat hasil'
            );

            kembaliPengiriman();
        }

        // ------------------------------------------
        // 4. MEMBATALKAN SURAT JALAN
        // ------------------------------------------
        if ($aksi === 'batalkan_surat_jalan') {
            $noSJ = trim($_POST['no_sj'] ?? '');
            if ($noSJ === '') {
                throw new Exception('Nomor Surat Jalan tidak ditemukan.');
            }

            $pdo->beginTransaction();
            $stmtBatal = $pdo->prepare("
                SELECT no_sj, no_so, status
                FROM pd_surat_jalan
                WHERE no_sj = ?
                FOR UPDATE
            ");
            $stmtBatal->execute([$noSJ]);
            $suratJalan = $stmtBatal->fetch(PDO::FETCH_ASSOC);

            if (!$suratJalan) {
                throw new Exception('Surat Jalan tidak ditemukan.');
            }
            if ($suratJalan['status'] !== 'Siap kirim') {
                throw new Exception('Hanya Surat Jalan berstatus Siap kirim yang dapat dibatalkan. Barang yang sudah dikirim tidak dapat dibatalkan dari menu ini.');
            }

            $stmtUpdateBatal = $pdo->prepare("
                UPDATE pd_surat_jalan
                SET status = 'Dibatalkan'
                WHERE no_sj = ? AND status = 'Siap kirim'
            ");
            $stmtUpdateBatal->execute([$noSJ]);
            if ($stmtUpdateBatal->rowCount() !== 1) {
                throw new Exception('Pembatalan Surat Jalan gagal diproses.');
            }

            $pdo->commit();
            popupPengiriman(
                'success',
                'Surat Jalan dibatalkan',
                'Surat Jalan ' . $noSJ . ' dibatalkan. Reservasi stok dilepas dan Sales Order dapat dibuatkan Surat Jalan baru.',
                'Kembali ke Daftar'
            );
            kembaliPengiriman();
        }

        throw new Exception('Aksi pengiriman tidak dikenali.');

    } catch (PDOException $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        popupPengiriman(
            'error',
            'Proses pengiriman gagal',
            'Kesalahan database: ' . $ex->getMessage(),
            'Coba Lagi'
        );

        kembaliPengiriman();

    } catch (Exception $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        popupPengiriman(
            'warning',
            'Data belum lengkap atau tidak sesuai',
            $ex->getMessage(),
            'Periksa Kembali'
        );

        kembaliPengiriman();
    }
}

// ==================================================
// DATA PETUGAS
// ==================================================

$petugasList = $pdo->query("
    SELECT id_pengguna, nama, peran
    FROM pd_pengguna
    WHERE peran IN (
        'Staff Penjualan',
        'Staff Marketing'
    )
    ORDER BY nama
")->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// SALES ORDER YANG BISA DIBUATKAN SURAT JALAN
// ==================================================

$daftarSO = $pdo->query("
    SELECT
        so.no_so,
        so.tanggal,
        so.total_bruto,
        so.status,
        p.nama_pelanggan,
        (
            SELECT COUNT(*)
            FROM pd_sales_order_detail sod
            WHERE sod.no_so = so.no_so
        ) AS jumlah_barang
    FROM pd_sales_order so
    INNER JOIN pd_pelanggan p
        ON p.kode_pelanggan = so.kode_pelanggan
    WHERE so.status = 'Disetujui'
      AND EXISTS (
          SELECT 1
          FROM pd_sales_order_detail sod
          WHERE sod.no_so = so.no_so
      )
      AND NOT EXISTS (
          SELECT 1
          FROM pd_surat_jalan sj
          WHERE sj.no_so = so.no_so
            AND sj.status <> 'Dibatalkan'
      )
    ORDER BY so.tanggal DESC, so.no_so DESC
")->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// DAFTAR SURAT JALAN
// ==================================================

$daftarSJ = $pdo->query("
    SELECT
        sj.no_sj,
        sj.no_so,
        sj.tgl_kirim,
        sj.tgl_diterima,
        sj.status,
        sj.dibuat_oleh,
        pg.nama AS nama_petugas,
        so.tanggal AS tanggal_so,
        so.total_bruto,
        p.nama_pelanggan,
        (
            SELECT COUNT(*)
            FROM pd_sales_order_detail sod
            WHERE sod.no_so = sj.no_so
        ) AS jumlah_barang,
        (
            SELECT COALESCE(SUM(qty), 0)
            FROM pd_sales_order_detail sod
            WHERE sod.no_so = sj.no_so
        ) AS total_qty
    FROM pd_surat_jalan sj
    INNER JOIN pd_sales_order so
        ON so.no_so = sj.no_so
    INNER JOIN pd_pelanggan p
        ON p.kode_pelanggan = so.kode_pelanggan
    INNER JOIN pd_pengguna pg
        ON pg.id_pengguna = sj.dibuat_oleh
    ORDER BY sj.no_sj DESC
")->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// DETAIL SURAT JALAN
// ==================================================

$detailSJ = null;
$detailBarang = [];

if (isset($_GET['detail'])) {

    $stmt = $pdo->prepare("
        SELECT
            sj.*,
            so.tanggal AS tanggal_so,
            so.total_bruto,
            p.nama_pelanggan,
            pg.nama AS nama_petugas
        FROM pd_surat_jalan sj
        INNER JOIN pd_sales_order so
            ON so.no_so = sj.no_so
        INNER JOIN pd_pelanggan p
            ON p.kode_pelanggan = so.kode_pelanggan
        INNER JOIN pd_pengguna pg
            ON pg.id_pengguna = sj.dibuat_oleh
        WHERE sj.no_sj = ?
    ");

    $stmt->execute([$_GET['detail']]);
    $detailSJ = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($detailSJ) {

        $stmtDetail = $pdo->prepare("
            SELECT
                sod.kode_barang,
                b.nama_barang,
                b.satuan,
                sod.qty,
                sod.harga_satuan,
                sod.subtotal
            FROM pd_sales_order_detail sod
            INNER JOIN pd_barang b
                ON b.kode_barang = sod.kode_barang
            WHERE sod.no_so = ?
            ORDER BY sod.id_detail
        ");

        $stmtDetail->execute([$detailSJ['no_so']]);
        $detailBarang = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ==================================================
// RINGKASAN
// ==================================================

$totalSJ = count($daftarSJ);
$totalSiapKirim = 0;
$totalDikirim = 0;
$totalDiterima = 0;

foreach ($daftarSJ as $item) {

    if ($item['status'] === 'Siap kirim') {
        $totalSiapKirim++;
    } elseif ($item['status'] === 'Dikirim') {
        $totalDikirim++;
    } elseif ($item['status'] === 'Diterima') {
        $totalDiterima++;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengiriman Barang - SIA MBR</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f1f6f5;
    color: #29413e;
}

.container {
    max-width: 1250px;
    margin: auto;
}

.top-navigation {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-bottom: 22px;
}

h1 {
    color: #075b59;
    margin-top: 0;
}

.subtitle {
    color: #718580;
    margin-bottom: 25px;
}

.button {
    display: inline-block;
    padding: 10px 15px;
    background: #0d8983;
    color: white;
    border: 0;
    border-radius: 7px;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
    text-decoration: none;
    font-family: Arial, sans-serif;
}

.button:hover {
    filter: brightness(.94);
}

.button-dark {
    background: #075b59;
}

.button-light {
    background: white;
    color: #075b59;
    border: 1px solid #9fc5be;
}

.button-green {
    background: #0d8983;
}

.button-red {
    background: #d64f54;
}

.button-gray {
    background: #64748b;
}

.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 20px;
    border: 1px solid #dcebe8;
    border-radius: 10px;
    box-shadow: 0 2px 9px rgba(7,91,89,.04);
}

.summary-card small {
    color: #718580;
}

.summary-card h2 {
    color: #0d8983;
    font-size: 28px;
    margin: 10px 0 0;
}

.panel {
    background: white;
    padding: 22px;
    border: 1px solid #dcebe8;
    border-radius: 10px;
    margin-bottom: 24px;
    box-shadow: 0 2px 9px rgba(7,91,89,.04);
}

.panel h2 {
    margin-top: 0;
    color: #075b59;
    font-size: 18px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 15px;
}

label {
    display: block;
    margin-bottom: 7px;
    color: #35564f;
    font-size: 13px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #c9ded9;
    border-radius: 7px;
    background: white;
    font-size: 13px;
    font-family: Arial, sans-serif;
}

input:focus, select:focus {
    outline: none;
    border-color: #0d8983;
    box-shadow: 0 0 0 2px rgba(13,137,131,.08);
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
    margin-top: 13px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e3eeeb;
    text-align: left;
    font-size: 12px;
    vertical-align: middle;
}

th {
    background: #e8f4f1;
    color: #075b59;
    white-space: nowrap;
}

tr:hover td {
    background: #f8fbfa;
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.status-Siap-kirim {
    color: #946500;
    background: #fff3cd;
}

.status-Dikirim {
    color: #075b59;
    background: #dcefea;
}

.status-Diterima {
    color: #166534;
    background: #d9f2e4;
}

.info {
    background: #e8f4f1;
    color: #075b59;
    border: 1px solid #cce5df;
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 12px;
    line-height: 1.7;
}

.warning {
    background: #fff6df;
    color: #8a6318;
    border: 1px solid #f2dfae;
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 12px;
    line-height: 1.6;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #81908d;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    align-items: center;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}

.detail-box {
    padding: 13px;
    background: #f1f8f6;
    border: 1px solid #dcebe8;
    border-radius: 8px;
}

.detail-box small {
    display: block;
    color: #738580;
    font-size: 11px;
    margin-bottom: 7px;
}

.detail-box strong {
    color: #075b59;
    font-size: 13px;
}

.action-form {
    display: inline;
}

@media(max-width:700px) {

    body {
        padding: 12px;
    }

    .panel {
        padding: 15px;
    }

}

</style>

</head>

<body>

<div class="container">

    <!-- NAVIGASI -->
    <div class="top-navigation">

        <a href="../index.php" class="button button-dark">
            ← Menu Utama
        </a>

        <a href="../../../../logout.php" class="button button-light">
            Portal Utama
        </a>

        <a href="pesanan.php" class="button button-light">
            Pesanan Penjualan
        </a>

    </div>

    <h1>Pengiriman Barang</h1>

    <p class="subtitle">
        Pembuatan Surat Jalan, pengiriman barang, dan konfirmasi penerimaan pd_pelanggan.
    </p>

    <!-- RINGKASAN -->
    <div class="summary">

        <div class="summary-card">
            <small>Total Surat Jalan</small>
            <h2><?= number_format($totalSJ) ?></h2>
        </div>

        <div class="summary-card">
            <small>Siap Kirim</small>
            <h2><?= number_format($totalSiapKirim) ?></h2>
        </div>

        <div class="summary-card">
            <small>Sedang Dikirim</small>
            <h2><?= number_format($totalDikirim) ?></h2>
        </div>

        <div class="summary-card">
            <small>Sudah Diterima</small>
            <h2><?= number_format($totalDiterima) ?></h2>
        </div>

    </div>

    <!-- FORM SURAT JALAN -->
    <section class="panel">

        <h2>Buat Surat Jalan Baru</h2>

        <div class="info">
            Pilih Sales Order yang sudah disetujui. Sistem akan memeriksa
            ketersediaan seluruh barang sebelum Surat Jalan dibuat.
        </div>

        <?php if (count($daftarSO) > 0 && count($petugasList) > 0): ?>

            <form
                method="POST"
                data-popup-confirm
                data-popup-title="Buat Surat Jalan?"
                data-popup-message="Barang akan dicatat sebagai siap kirim. Pastikan Sales Order dan petugas sudah benar."
                data-popup-primary="Buat"
                data-popup-secondary="Periksa Lagi"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_pengiriman']) ?>"
                >

                <input type="hidden" name="aksi" value="buat_surat_jalan">

                <div class="form-grid">

                    <div>
                        <label>Sales Order</label>

                        <select name="no_so" required>

                            <option value="">
                                -- Pilih Sales Order --
                            </option>

                            <?php foreach ($daftarSO as $so): ?>

                                <option value="<?= e($so['no_so']) ?>">

                                    <?= e($so['no_so']) ?>
                                    -
                                    <?= e($so['nama_pelanggan']) ?>
                                    -
                                    <?= (int)$so['jumlah_barang'] ?> jenis barang

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label>Dibuat Oleh</label>

                        <select name="dibuat_oleh" required>

                            <option value="">
                                -- Pilih Petugas --
                            </option>

                            <?php foreach ($petugasList as $user): ?>

                                <option value="<?= (int)$user['id_pengguna'] ?>">

                                    <?= e($user['nama']) ?>
                                    - <?= e($user['peran']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <br>

                <button type="submit" class="button button-green">
                    + Buat Surat Jalan
                </button>

            </form>

        <?php else: ?>

            <div class="empty">
                Belum ada Sales Order berstatus Disetujui yang bisa dibuatkan Surat Jalan,
                atau data petugas belum tersedia.
            </div>

        <?php endif; ?>

    </section>

    <!-- DETAIL SURAT JALAN -->
    <?php if ($detailSJ): ?>

        <section class="panel">

            <h2>Detail Surat Jalan</h2>

            <div class="detail-grid">

                <div class="detail-box">
                    <small>Nomor Surat Jalan</small>
                    <strong><?= e($detailSJ['no_sj']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Nomor Sales Order</small>
                    <strong><?= e($detailSJ['no_so']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Pelanggan</small>
                    <strong><?= e($detailSJ['nama_pelanggan']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Status</small>
                    <strong><?= e($detailSJ['status']) ?></strong>
                </div>

                <div class="detail-box">
                    <small>Tanggal Kirim</small>
                    <strong><?= e($detailSJ['tgl_kirim'] ?? '-') ?></strong>
                </div>

                <div class="detail-box">
                    <small>Tanggal Diterima</small>
                    <strong><?= e($detailSJ['tgl_diterima'] ?? '-') ?></strong>
                </div>

            </div>

            <p>
                <strong>Petugas:</strong>
                <?= e($detailSJ['nama_petugas']) ?>
            </p>

            <h3 style="color:#075b59;font-size:15px;">
                Rincian Barang
            </h3>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($detailBarang) > 0): ?>

                            <?php foreach ($detailBarang as $i => $barang): ?>

                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= e($barang['kode_barang']) ?></td>
                                    <td><?= e($barang['nama_barang']) ?></td>
                                    <td><?= number_format((float)$barang['qty'],3,',','.') ?></td>
                                    <td><?= e($barang['satuan']) ?></td>
                                    <td>Rp <?= number_format((float)$barang['harga_satuan'],2,',','.') ?></td>
                                    <td>Rp <?= number_format((float)$barang['subtotal'],2,',','.') ?></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="empty">
                                    Tidak ada rincian pd_barang.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <br>

            <a href="pengiriman.php" class="button button-light">
                Tutup Detail
            </a>

        </section>

    <?php endif; ?>

    <!-- DAFTAR SURAT JALAN -->
    <section class="panel">

        <h2>Daftar Surat Jalan</h2>

        <div class="info">
            Alur pengiriman: Siap kirim → Dikirim → Diterima.
            Stok barang akan dikurangi ketika status diubah menjadi Dikirim.
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>No. Surat Jalan</th>
                        <th>No. Sales Order</th>
                        <th>Pelanggan</th>
                        <th>Jumlah Jenis Barang</th>
                        <th>Total Qty</th>
                        <th>Tanggal Kirim</th>
                        <th>Tanggal Diterima</th>
                        <th>Status</th>
                        <th>Petugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($daftarSJ) > 0): ?>

                        <?php foreach ($daftarSJ as $i => $item): ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <strong><?= e($item['no_sj']) ?></strong>
                                </td>

                                <td><?= e($item['no_so']) ?></td>

                                <td><?= e($item['nama_pelanggan']) ?></td>

                                <td><?= (int)$item['jumlah_barang'] ?></td>

                                <td><?= number_format((float)$item['total_qty'],3,',','.') ?></td>

                                <td><?= e($item['tgl_kirim'] ?? '-') ?></td>

                                <td><?= e($item['tgl_diterima'] ?? '-') ?></td>

                                <td>
                                    <span class="status status-<?= str_replace(' ', '-', e($item['status'])) ?>">
                                        <?= e($item['status']) ?>
                                    </span>
                                </td>

                                <td><?= e($item['nama_petugas']) ?></td>

                                <td>

                                    <div class="actions">

                                        <a
                                            href="pengiriman.php?detail=<?= urlencode($item['no_sj']) ?>"
                                            class="button"
                                        >
                                            Detail
                                        </a>

                                        <?php if ($item['status'] === 'Siap kirim'): ?>

                                            <form
                                                method="POST"
                                                class="action-form"
                                                data-popup-confirm
                                                data-popup-title="Kirim barang sekarang?"
                                                data-popup-message="Stok barang akan dikurangi sesuai detail Sales Order setelah pengiriman diproses."
                                                data-popup-primary="Kirim"
                                                data-popup-secondary="Batal"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION['csrf_pengiriman']) ?>"
                                                >

                                                <input type="hidden" name="aksi" value="kirim_barang">

                                                <input
                                                    type="hidden"
                                                    name="no_sj"
                                                    value="<?= e($item['no_sj']) ?>"
                                                >

                                                <button type="submit" class="button button-green">
                                                    Kirim Barang
                                                </button>

                                            </form>

                                            <form
                                                method="POST"
                                                class="action-form"
                                                data-popup-confirm
                                                data-popup-title="Batalkan Surat Jalan?"
                                                data-popup-message="Surat Jalan akan dibatalkan dan reservasi stok dilepas. Tindakan ini hanya tersedia sebelum barang dikirim."
                                                data-popup-primary="Ya, Batalkan"
                                                data-popup-secondary="Kembali"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_pengiriman']) ?>">
                                                <input type="hidden" name="aksi" value="batalkan_surat_jalan">
                                                <input type="hidden" name="no_sj" value="<?= e($item['no_sj']) ?>">
                                                <button type="submit" class="button button-red">Batalkan</button>
                                            </form>

                                        <?php elseif ($item['status'] === 'Dikirim'): ?>

                                            <form
                                                method="POST"
                                                class="action-form"
                                                data-popup-confirm
                                                data-popup-title="Konfirmasi barang diterima?"
                                                data-popup-message="Pastikan pelanggan sudah menerima barang sebelum mengonfirmasi."
                                                data-popup-primary="Konfirmasi"
                                                data-popup-secondary="Batal"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION['csrf_pengiriman']) ?>"
                                                >

                                                <input type="hidden" name="aksi" value="konfirmasi_diterima">

                                                <input
                                                    type="hidden"
                                                    name="no_sj"
                                                    value="<?= e($item['no_sj']) ?>"
                                                >

                                                <button type="submit" class="button button-green">
                                                    Konfirmasi Diterima
                                                </button>

                                            </form>

                                        <?php elseif ($item['status'] === 'Diterima'): ?>

                                            <span class="status status-Diterima">Selesai</span>

                                        <?php else: ?>

                                            <span class="status status-Dibatalkan">Dibatalkan</span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="11" class="empty">
                                Belum ada Surat Jalan yang dibuat.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<!-- INCLUDE POPUP BERSAMA -->
<?php require __DIR__ . '/popup.php'; ?>

</body>
</html>