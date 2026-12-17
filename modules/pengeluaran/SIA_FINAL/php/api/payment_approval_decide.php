<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
try {
    // Approval pembayaran hanya boleh diputuskan oleh akun manajer pusat.
    $sessionRole = trim((string)($_SESSION['sia_user']['role'] ?? ''));
    if (stripos($sessionRole, 'Manajer') === false) {
        throw new RuntimeException('Hanya akun manajer yang dapat memutuskan pembayaran.');
    }

    $input=json_decode(file_get_contents('php://input'),true);
    if(!is_array($input)) throw new InvalidArgumentException('Data approval tidak valid.');
    $paymentId=(int)($input['payment_id']??0); $approverId=(int)($input['approver_id']??0);
    $decision=$input['decision']??''; $notes=trim($input['notes']??'');
    if(!$paymentId||!$approverId||!in_array($decision,['DISETUJUI','DITOLAK'],true)) throw new InvalidArgumentException('Pilihan approval tidak valid.');
    $pdo->beginTransaction();
    $q=$pdo->prepare("SELECT p.payment_id,p.status,pa.approval_id,pa.approver_id,pa.decision FROM pg_payable_payments p JOIN pg_payment_approvals pa ON pa.payment_id=p.payment_id WHERE p.payment_id=? FOR UPDATE");
    $q->execute([$paymentId]); $row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row) throw new InvalidArgumentException('Voucher pembayaran tidak ditemukan.');
    if((int)$row['approver_id']!==$approverId) throw new InvalidArgumentException('Hanya approver yang ditunjuk yang dapat memutuskan voucher ini.');
    if($row['status']!=='MENUNGGU_APPROVAL'||$row['decision']!=='MENUNGGU') throw new InvalidArgumentException('Voucher sudah diproses.');
    if($decision==='DITOLAK' && $notes==='') throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
    $active=$pdo->prepare("SELECT employee_id FROM pg_employees WHERE employee_id=? AND is_active IS TRUE");
    $active->execute([$approverId]);
    if(!$active->fetch()) throw new InvalidArgumentException('Approver sudah tidak aktif atau tidak ditemukan.');
    $q=$pdo->prepare("UPDATE pg_payment_approvals SET decision=?,decision_at=NOW(),notes=? WHERE approval_id=?"); $q->execute([$decision,$notes?:null,$row['approval_id']]);
    $q=$pdo->prepare("UPDATE pg_payable_payments SET status=? WHERE payment_id=?"); $q->execute([$decision,$paymentId]);
    $pdo->commit(); echo json_encode(['success'=>true,'message'=>'Keputusan approval berhasil disimpan.']);
} catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); http_response_code(400); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
