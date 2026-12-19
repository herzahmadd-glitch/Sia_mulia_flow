<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
try {
    $invoices=$pdo->query("SELECT invoice_id,invoice_number,supplier_invoice_no,outstanding_amount,due_date,supplier_id
                           FROM pg_supplier_invoices WHERE status IN ('TERVERIFIKASI','SEBAGIAN_DIBAYAR') AND outstanding_amount>0
                           ORDER BY due_date ASC")->fetchAll(PDO::FETCH_ASSOC);
    $banks=$pdo->query("SELECT bank_account_id,account_name,bank_name,current_balance FROM pg_bank_accounts WHERE LOWER(CAST(is_active AS TEXT)) IN ('1','t','true') ORDER BY account_name")->fetchAll(PDO::FETCH_ASSOC);
    $employees=$pdo->query("SELECT employee_id,employee_name FROM pg_employees WHERE LOWER(CAST(is_active AS TEXT)) IN ('1','t','true') ORDER BY employee_name")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>['invoices'=>$invoices,'banks'=>$banks,'employees'=>$employees]]);
} catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
