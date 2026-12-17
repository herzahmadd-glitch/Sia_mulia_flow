<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../../../../../includes/intercycle.php';
header('Content-Type: application/json');
try {
    $sessionRole = trim((string)($_SESSION['sia_user']['role'] ?? ''));
    if (stripos($sessionRole, 'Manajer') === false) {
        throw new RuntimeException('Hanya akun manajer yang dapat melakukan pelunasan pembayaran.');
    }
    $input=json_decode(file_get_contents('php://input'),true); if(!is_array($input)) throw new InvalidArgumentException('Data tidak valid.');
    $paymentId=(int)($input['payment_id']??0); if(!$paymentId) throw new InvalidArgumentException('Voucher tidak valid.');
    $pdo->beginTransaction();
    // Lock voucher first so concurrent settlement requests serialize safely.
    $q=$pdo->prepare("SELECT payment_id,invoice_id,bank_account_id,amount,status FROM pg_payable_payments WHERE payment_id=? FOR UPDATE");
    $q->execute([$paymentId]);
    $p=$q->fetch(PDO::FETCH_ASSOC);
    if(!$p) throw new InvalidArgumentException('Voucher tidak ditemukan.');

    // Do not let duplicate approval rows make an arbitrary approved row authorize payment.
    $q=$pdo->prepare("SELECT decision FROM pg_payment_approvals WHERE payment_id=? FOR UPDATE");
    $q->execute([$paymentId]);
    $approvalRows=$q->fetchAll(PDO::FETCH_COLUMN);
    if(count($approvalRows)!==1 || $approvalRows[0]!=='DISETUJUI') {
        throw new InvalidArgumentException('Voucher harus memiliki tepat satu keputusan approval DISETUJUI sebelum ditandai dibayar.');
    }
    if($p['status']!=='DISETUJUI') throw new InvalidArgumentException('Status voucher harus DISETUJUI sebelum ditandai dibayar.');
    if(!is_numeric($p['amount']) || !is_finite((float)$p['amount']) || (float)$p['amount']<=0) {
        throw new InvalidArgumentException('Nominal voucher tidak valid.');
    }
    $q=$pdo->prepare("SELECT outstanding_amount,status FROM pg_supplier_invoices WHERE invoice_id=? FOR UPDATE"); $q->execute([$p['invoice_id']]); $invoice=$q->fetch(PDO::FETCH_ASSOC);
    if(!$invoice||!in_array($invoice['status'],['TERVERIFIKASI','SEBAGIAN_DIBAYAR'],true)) throw new InvalidArgumentException('Status faktur tidak mengizinkan pembayaran.');
    if((float)$p['amount']>(float)$invoice['outstanding_amount']+0.001) throw new InvalidArgumentException('Sisa utang lebih kecil daripada nominal voucher.');
    $q=$pdo->prepare("SELECT current_balance FROM pg_bank_accounts WHERE bank_account_id=? AND is_active IS TRUE FOR UPDATE"); $q->execute([$p['bank_account_id']]); $bank=$q->fetch(PDO::FETCH_ASSOC);
    if(!$bank) throw new InvalidArgumentException('Rekening bank tidak aktif atau tidak ditemukan.');
    if((float)$bank['current_balance'] < (float)$p['amount']) throw new InvalidArgumentException('Saldo rekening tidak mencukupi untuk pembayaran ini.');
    $newOutstanding=round((float)$invoice['outstanding_amount']-(float)$p['amount'],2);
    $invoiceStatus=$newOutstanding<=0.001?'LUNAS':'SEBAGIAN_DIBAYAR';
    $q=$pdo->prepare("UPDATE pg_supplier_invoices SET outstanding_amount=?,status=? WHERE invoice_id=?"); $q->execute([max(0,$newOutstanding),$invoiceStatus,$p['invoice_id']]);
    $q=$pdo->prepare("UPDATE pg_bank_accounts SET current_balance=current_balance-? WHERE bank_account_id=?"); $q->execute([$p['amount'],$p['bank_account_id']]);
    $q=$pdo->prepare("UPDATE pg_payable_payments SET status='DIBAYAR' WHERE payment_id=?"); $q->execute([$paymentId]);
    // Pelunasan utang otomatis mengurangi saldo bank di buku besar.
    siaPostSupplierPayment($pdo, $paymentId);
    $pdo->commit(); echo json_encode(['success'=>true,'message'=>'Pembayaran berhasil dicatat.']);
} catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); http_response_code(400); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
