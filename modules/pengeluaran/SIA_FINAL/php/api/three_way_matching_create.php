<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../../includes/intercycle.php';
header('Content-Type: application/json');
try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) throw new InvalidArgumentException('Data matching tidak valid.');
    $invoiceId=(int)($input['invoice_id']??0);
    $receiptId=(int)($input['receipt_id']??0);
    $matchedBy=(int)($input['matched_by']??0);
    $notes=trim($input['notes']??'');
    if (!$invoiceId||!$receiptId||!$matchedBy) throw new InvalidArgumentException('Pilih faktur, penerimaan, dan pemeriksa.');
    $pdo->beginTransaction();
    $q=$pdo->prepare("SELECT invoice_id, po_id, status, total_amount, tax_amount FROM pg_supplier_invoices WHERE invoice_id=? FOR UPDATE");
    $q->execute([$invoiceId]); $invoice=$q->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) throw new InvalidArgumentException('Faktur tidak ditemukan.');
    if ($invoice['status']!=='MENUNGGU_MATCHING') throw new InvalidArgumentException('Faktur ini tidak lagi menunggu matching.');
    $q=$pdo->prepare("SELECT receipt_id, po_id, status FROM pg_goods_receipts WHERE receipt_id=? FOR UPDATE");
    $q->execute([$receiptId]); $receipt=$q->fetch(PDO::FETCH_ASSOC);
    if (!$receipt) throw new InvalidArgumentException('Penerimaan barang tidak ditemukan.');
    if ((int)$receipt['po_id']!==(int)$invoice['po_id']) throw new InvalidArgumentException('PO pada faktur dan penerimaan harus sama.');
    if (!in_array($receipt['status'],['DITERIMA','DITERIMA_SEBAGIAN'],true)) throw new InvalidArgumentException('Penerimaan belum selesai diperiksa QC.');
    $q=$pdo->prepare("SELECT employee_id FROM pg_employees WHERE employee_id=? AND is_active IS TRUE");
    $q->execute([$matchedBy]); if (!$q->fetch()) throw new InvalidArgumentException('Pemeriksa tidak ditemukan atau tidak aktif.');
    $q=$pdo->prepare("SELECT COUNT(*) FROM pg_three_way_matchings WHERE invoice_id=? AND result IN ('COCOK','PERLU_REVIEW')");
    $q->execute([$invoiceId]);
    if ((int)$q->fetchColumn()>0) throw new InvalidArgumentException('Faktur ini sudah cocok atau masih menunggu keputusan review.');

    // Cocokkan kuantitas faktur dengan barang yang lolos QC pada LPB
    // yang dipilih, bukan akumulasi penerimaan dari LPB lain.
    $q=$pdo->prepare("SELECT id.po_detail_id, id.quantity AS invoice_qty, id.unit_price AS invoice_price,
                             pod.quantity AS ordered_qty, pod.unit_price AS po_price,
                             COALESCE(grd.quantity_accepted, 0) AS accepted_qty,
                             po.subtotal AS po_subtotal, po.tax_amount AS po_tax_amount
                      FROM pg_invoice_details id
                      JOIN pg_purchase_order_details pod ON pod.po_detail_id=id.po_detail_id
                      JOIN pg_purchase_orders po ON po.po_id=pod.po_id
                      LEFT JOIN pg_goods_receipt_details grd
                        ON grd.po_detail_id=pod.po_detail_id AND grd.receipt_id=?
                      WHERE id.invoice_id=? AND pod.po_id=?");
    $q->execute([$receiptId,$invoiceId,$invoice['po_id']]); $lines=$q->fetchAll(PDO::FETCH_ASSOC);
    if (!$lines) throw new InvalidArgumentException('Detail faktur tidak ditemukan.');
    $expectedSubtotal=0.0; $actualSubtotal=0.0;
    $poSubtotal=(float)$lines[0]['po_subtotal'];
    $poTax=(float)$lines[0]['po_tax_amount'];
    $quantityMismatch=false; $priceMismatch=false;
    foreach ($lines as $line) {
        $qty=(float)$line['invoice_qty']; $price=(float)$line['invoice_price'];
        $accepted=(float)$line['accepted_qty']; $poPrice=(float)$line['po_price'];
        $expectedSubtotal += $qty*$poPrice;
        $actualSubtotal += $qty*$price;
        if ($qty > $accepted + 0.0005 || $qty > (float)$line['ordered_qty'] + 0.0005) {
            $quantityMismatch=true;
        }
        if (abs($price-$poPrice)>0.01) $priceMismatch=true;
    }
    // Untuk penagihan parsial, pajak PO dibandingkan secara proporsional.
    $expectedTax = $poSubtotal > 0 ? ($expectedSubtotal / $poSubtotal) * $poTax : 0.0;
    $actualTax = (float)$invoice['tax_amount'];
    $difference=round(($actualSubtotal+$actualTax)-($expectedSubtotal+$expectedTax),2);
    if ($quantityMismatch) $result='TIDAK_COCOK';
    elseif ($priceMismatch || abs($actualTax-$expectedTax)>0.01) $result='PERLU_REVIEW';
    else $result='COCOK';
    $q=$pdo->prepare("INSERT INTO pg_three_way_matchings (invoice_id,po_id,receipt_id,matched_by,result,difference_amount,notes) VALUES (?,?,?,?,?,?,?)");
    $q->execute([$invoiceId,$invoice['po_id'],$receiptId,$matchedBy,$result,$difference,$notes?:null]);
    if ($result==='COCOK') {
        $q=$pdo->prepare("UPDATE pg_supplier_invoices SET status='TERVERIFIKASI' WHERE invoice_id=?");
        $q->execute([$invoiceId]);
        // Three-way match valid: akui persediaan/PPN masukan dan utang ke buku besar.
        siaPostPurchaseInvoice($pdo, $invoiceId);
    }
    $pdo->commit();
    echo json_encode(['success'=>true,'message'=>'Matching selesai.','data'=>['result'=>$result,'difference_amount'=>$difference]]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
