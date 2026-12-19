<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
try {
    $input=json_decode(file_get_contents('php://input'),true);
    if (!is_array($input)) throw new InvalidArgumentException('Data pembayaran tidak valid.');
    $number=trim($input['payment_number']??''); $invoiceId=(int)($input['invoice_id']??0);
    $bankId=(int)($input['bank_account_id']??0); $date=$input['payment_date']??'';
    $amount=$input['amount']??null; $method=$input['payment_method']??'';
    $reference=trim($input['reference_no']??''); $createdBy=(int)($input['created_by']??0); $approver=(int)($input['approver_id']??0);
    if (!$number||!$invoiceId||!$bankId||!$date||!$createdBy||!$approver) throw new InvalidArgumentException('Lengkapi seluruh informasi pembayaran dan approver.');
    if ($createdBy===$approver) throw new InvalidArgumentException('Pembuat voucher tidak boleh menyetujui voucher sendiri.');
    if (!is_numeric($amount)||!is_finite((float)$amount)||(float)$amount<=0) throw new InvalidArgumentException('Nominal pembayaran harus lebih dari nol.');
    if (!in_array($method,['TRANSFER','TUNAI','GIRO','LAINNYA'],true)) throw new InvalidArgumentException('Metode pembayaran tidak valid.');
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date); if (!$dt||$dt->format('Y-m-d')!==$date) throw new InvalidArgumentException('Tanggal pembayaran tidak valid.');
    $amount=round((float)$amount,2);
    $pdo->beginTransaction();
    $q=$pdo->prepare("SELECT invoice_id,outstanding_amount,status FROM pg_supplier_invoices WHERE invoice_id=? FOR UPDATE"); $q->execute([$invoiceId]); $invoice=$q->fetch(PDO::FETCH_ASSOC);
    if (!$invoice||!in_array($invoice['status'],['TERVERIFIKASI','SEBAGIAN_DIBAYAR'],true)) throw new InvalidArgumentException('Faktur belum terverifikasi atau tidak dapat dibayar.');
    $q=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM pg_payable_payments WHERE invoice_id=? AND status IN ('MENUNGGU_APPROVAL','DISETUJUI')");
    $q->execute([$invoiceId]); $reserved=(float)$q->fetchColumn();
    $available=round((float)$invoice['outstanding_amount']-$reserved,2);
    if ($amount>$available+0.001) throw new InvalidArgumentException('Nominal pembayaran melebihi sisa utang yang belum dipesan voucher lain.');
    $q=$pdo->prepare("SELECT bank_account_id FROM pg_bank_accounts WHERE bank_account_id=? AND LOWER(CAST(is_active AS TEXT)) IN ('1','t','true')"); $q->execute([$bankId]); if (!$q->fetch()) throw new InvalidArgumentException('Rekening bank tidak aktif atau tidak ditemukan.');
    $q=$pdo->prepare("SELECT employee_id FROM pg_employees WHERE employee_id=? AND LOWER(CAST(is_active AS TEXT)) IN ('1','t','true')"); $q->execute([$createdBy]); if (!$q->fetch()) throw new InvalidArgumentException('Pembuat pembayaran tidak aktif.');
    $q->execute([$approver]); if (!$q->fetch()) throw new InvalidArgumentException('Approver tidak aktif.');
    $q=$pdo->prepare("INSERT INTO pg_payable_payments(payment_number,invoice_id,bank_account_id,payment_date,amount,payment_method,reference_no,status,created_by) VALUES(?,?,?,?,?,?,?,'MENUNGGU_APPROVAL',?) RETURNING payment_id");
    $q->execute([$number,$invoiceId,$bankId,$date,$amount,$method,$reference?:null,$createdBy]); $paymentId=(int)$q->fetchColumn(); if($paymentId<=0) throw new RuntimeException('ID voucher pembayaran gagal dibuat oleh PostgreSQL.');
    $q=$pdo->prepare("INSERT INTO pg_payment_approvals(payment_id,approver_id,decision) VALUES(?,?,'MENUNGGU')"); $q->execute([$paymentId,$approver]);
    $pdo->commit(); echo json_encode(['success'=>true,'message'=>'Voucher pembayaran berhasil dibuat dan menunggu approval.','data'=>['payment_id'=>$paymentId]]);
} catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); http_response_code(400); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
