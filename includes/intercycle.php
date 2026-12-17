<?php
/**
 * Integrasi lintas siklus MuliaFlow.
 * Semua pemanggilan dilakukan memakai koneksi PDO database sia_mulia_flow
 * dan transaksi pemanggil, sehingga transaksi operasional dan jurnal atomik.
 */
if (!function_exists('siaQueueSalesOrderForPpic')) {
    /**
     * Membuat kebutuhan PPIC dari Sales Order. Tidak membuat perintah produksi
     * otomatis; PPIC tetap meninjau dan mengajukan perintah melalui modul Produksi.
     */
    function siaQueueSalesOrderForPpic(PDO $pdo, string $noSO): int
    {
        $so = $pdo->prepare("SELECT status FROM pd_sales_order WHERE no_so = ? FOR UPDATE");
        $so->execute([$noSO]);
        $status = $so->fetchColumn();
        if (!in_array($status, ['Disetujui', 'Pending'], true)) {
            return 0;
        }

        $lines = $pdo->prepare("SELECT id_detail, kode_barang, qty FROM pd_sales_order_detail WHERE no_so = ? ORDER BY id_detail");
        $lines->execute([$noSO]);
        $upsert = $pdo->prepare("INSERT INTO sia_permintaan_produksi_so
            (no_so,id_detail_so,kode_barang,id_barang_produksi,qty_pesanan,stok_tersedia,qty_perintah_terbuka,qty_kebutuhan_produksi,faktor_konversi,status)
            VALUES (?,?,?,?,?,?,?,?,?,?)
            ON CONFLICT (no_so,id_detail_so) DO UPDATE SET
              id_barang_produksi=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.id_barang_produksi ELSE EXCLUDED.id_barang_produksi END,
              qty_pesanan=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.qty_pesanan ELSE EXCLUDED.qty_pesanan END,
              stok_tersedia=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.stok_tersedia ELSE EXCLUDED.stok_tersedia END,
              qty_perintah_terbuka=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.qty_perintah_terbuka ELSE EXCLUDED.qty_perintah_terbuka END,
              qty_kebutuhan_produksi=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.qty_kebutuhan_produksi ELSE EXCLUDED.qty_kebutuhan_produksi END,
              faktor_konversi=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.faktor_konversi ELSE EXCLUDED.faktor_konversi END,
              status=CASE WHEN sia_permintaan_produksi_so.status='PERINTAH_DIBUAT' THEN sia_permintaan_produksi_so.status ELSE EXCLUDED.status END");
        $count = 0;
        foreach ($lines->fetchAll(PDO::FETCH_ASSOC) as $line) {
            $q = $pdo->prepare("SELECT m.id_sumber AS id_barang_produksi,m.faktor_konversi,b.stok
                FROM sia_pemetaan_persediaan m JOIN pd_barang b ON b.kode_barang=m.id_tujuan
                WHERE m.jenis_integrasi='PRODUKSI_KE_PENDAPATAN' AND m.id_tujuan=? AND m.aktif IS TRUE
                LIMIT 1 FOR UPDATE OF b");
            $q->execute([$line['kode_barang']]);
            $map = $q->fetch(PDO::FETCH_ASSOC);
            if (!$map) {
                $upsert->execute([$noSO,$line['id_detail'],$line['kode_barang'],null,$line['qty'],0,0,0,1,'TIDAK_DIPETAKAN']);
                $count++;
                continue;
            }
            $factor = (float)$map['faktor_konversi'];
            if ($factor <= 0) { throw new RuntimeException('Faktor konversi pemetaan persediaan tidak valid.'); }
            // Hitung produksi terbuka hanya dari alokasi yang terhubung ke
            // baris permintaan SO ini. Jangan mengurangi seluruh perintah produksi
            // produk yang sama karena bisa jadi milik Sales Order lain.
            $open = $pdo->prepare("
                SELECT COALESCE(SUM(a.qty_alokasi - a.qty_diterima), 0)
                FROM sia_permintaan_produksi_so q
                INNER JOIN sia_alokasi_produksi_so a
                    ON a.id_permintaan = q.id
                INNER JOIN pr_perintah_produksi pp
                    ON pp.no_perintah = a.no_perintah
                WHERE q.no_so = ?
                  AND q.id_detail_so = ?
                  AND COALESCE(pp.status_persetujuan, '') <> 'Ditolak'
            ");
            $open->execute([$noSO, $line['id_detail']]);
            $openTarget = (float)$open->fetchColumn() * $factor;

            // Stok fisik yang sama tidak boleh dihitung penuh untuk setiap SO.
            // Prioritaskan SO yang lebih dahulu disetujui/dibuat; kurangi kebutuhan
            // bersih SO sebelumnya setelah memperhitungkan alokasi produksi yang masih terbuka.
            $priorDemandQ = $pdo->prepare("
                SELECT q.qty_pesanan, q.faktor_konversi,
                       COALESCE(SUM(CASE WHEN COALESCE(pp.status_persetujuan, '') <> 'Ditolak'
                           THEN GREATEST(a.qty_alokasi - a.qty_diterima, 0) ELSE 0 END), 0) AS qty_alokasi_terbuka
                FROM sia_permintaan_produksi_so q
                INNER JOIN pd_sales_order so ON so.no_so=q.no_so
                LEFT JOIN sia_alokasi_produksi_so a ON a.id_permintaan=q.id
                LEFT JOIN pr_perintah_produksi pp ON pp.no_perintah=a.no_perintah
                WHERE q.kode_barang=?
                  AND so.status IN ('Disetujui','Pending')
                  AND NOT EXISTS (
                      SELECT 1 FROM pd_surat_jalan sj
                      WHERE sj.no_so=q.no_so AND sj.status IN ('Dikirim','Diterima')
                  )
                  AND (so.tanggal < (SELECT tanggal FROM pd_sales_order WHERE no_so=?)
                       OR (so.tanggal = (SELECT tanggal FROM pd_sales_order WHERE no_so=?) AND so.no_so < ?)
                       OR (so.no_so=? AND q.id_detail_so < ?))
                GROUP BY q.id, q.qty_pesanan, q.faktor_konversi, so.tanggal, so.no_so
            ");
            $priorDemandQ->execute([
                $line['kode_barang'], $noSO, $noSO, $noSO, $noSO, $line['id_detail']
            ]);
            $priorNetDemand = 0.0;
            foreach ($priorDemandQ->fetchAll(PDO::FETCH_ASSOC) as $prior) {
                $priorFactor = (float)$prior['faktor_konversi'];
                if ($priorFactor <= 0) {
                    throw new RuntimeException('Faktor konversi pada antrean SO sebelumnya tidak valid.');
                }
                $priorOpen = (float)$prior['qty_alokasi_terbuka'] * $priorFactor;
                $priorNetDemand += max(0, (float)$prior['qty_pesanan'] - $priorOpen);
            }

            $stock = max(0, (float)$map['stok'] - min((float)$map['stok'], $priorNetDemand));
            $needed = max(0, (float)$line['qty'] - $stock - $openTarget);
            $queueStatus = $needed > 0 ? 'PERLU_PPIC' : 'TIDAK_PERLU_PRODUKSI';
            $upsert->execute([$noSO,$line['id_detail'],$line['kode_barang'],$map['id_barang_produksi'],$line['qty'],$stock,$openTarget,$needed,$factor,$queueStatus]);
            $count++;
        }
        return $count;
    }
}

if (!function_exists('siaPostEvent')) {
    /** Ajukan peristiwa ke antrean persetujuan pusat; jurnal dibuat setelah disetujui manajer. */
    function siaPostEvent(PDO $pdo, string $code, string $reference, string $date,
                          array $components, ?string $bankReference = null,
                          ?string $description = null): array
    {
        require_once __DIR__ . '/../config/integrasi.php';
        $idUser = (int)($_SESSION['sia_user']['id_user'] ?? $_SESSION['sia_user_id'] ?? 0);
        $id = siaAjukanIntegrasi($pdo, $code, $reference, $date, $components, $idUser, $description, $bankReference);
        return ['id_persetujuan' => $id, 'no_jurnal' => null, 'status' => 'Menunggu'];
    }
}

if (!function_exists('siaPostPurchaseInvoice')) {
    function siaPostPurchaseInvoice(PDO $pdo, int $invoiceId): array
    {
        $q = $pdo->prepare(
            "SELECT invoice_number, invoice_date, subtotal, tax_amount, total_amount, status
             FROM pg_supplier_invoices WHERE invoice_id = ? FOR UPDATE"
        );
        $q->execute([$invoiceId]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r || !in_array($r['status'], ['TERVERIFIKASI', 'SEBAGIAN_DIBAYAR', 'LUNAS'], true)) {
            throw new RuntimeException('Faktur pembelian belum terverifikasi untuk dijurnal.');
        }
        return siaPostEvent($pdo, 'PG-UTANG', $r['invoice_number'], $r['invoice_date'], [
            ['k' => 'dpp', 'n' => (float)$r['subtotal']],
            ['k' => 'ppn', 'n' => (float)$r['tax_amount']],
            ['k' => 'total', 'n' => (float)$r['total_amount']],
        ], null, 'Pengakuan utang pemasok ' . $r['invoice_number']);
    }
}

if (!function_exists('siaPostSupplierPayment')) {
    function siaPostSupplierPayment(PDO $pdo, int $paymentId): array
    {
        $q = $pdo->prepare(
            "SELECT p.payment_number, p.payment_date, p.amount, p.reference_no,
                    b.coa_account_id, c.account_code, p.status
             FROM pg_payable_payments p
             JOIN pg_bank_accounts b ON b.bank_account_id = p.bank_account_id
             LEFT JOIN pg_chart_of_accounts c ON c.account_id = b.coa_account_id
             WHERE p.payment_id = ? FOR UPDATE"
        );
        $q->execute([$paymentId]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r || $r['status'] !== 'DIBAYAR') {
            throw new RuntimeException('Pembayaran pemasok belum berstatus dibayar.');
        }
        if (empty($r['account_code'])) {
            throw new RuntimeException('Rekening bank belum dipetakan ke kode akun akuntansi.');
        }
        return siaPostEvent($pdo, 'PG-BAYAR', $r['payment_number'], $r['payment_date'], [
            ['k' => 'jumlah', 'n' => (float)$r['amount'], 'akun' => $r['account_code']],
        ], $r['reference_no'] ?: null, 'Pembayaran utang pemasok ' . $r['payment_number']);
    }
}
