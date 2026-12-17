<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');
try {
    $sql="SELECT p.payment_id,p.payment_number,p.invoice_id,si.invoice_number,si.supplier_invoice_no,
                 s.supplier_name,p.bank_account_id,ba.account_name,ba.bank_name,p.payment_date,
                 p.amount,p.payment_method,p.reference_no,p.status,p.created_by,ec.employee_name AS created_by_name,
                 pa.approval_id,pa.approver_id,ea.employee_name AS approver_name,pa.decision,pa.notes AS approval_notes
          FROM pg_payable_payments p
          JOIN pg_supplier_invoices si ON si.invoice_id=p.invoice_id
          JOIN pg_suppliers s ON s.supplier_id=si.supplier_id
          JOIN pg_bank_accounts ba ON ba.bank_account_id=p.bank_account_id
          JOIN pg_employees ec ON ec.employee_id=p.created_by
          LEFT JOIN pg_payment_approvals pa ON pa.payment_id=p.payment_id
          LEFT JOIN pg_employees ea ON ea.employee_id=pa.approver_id
          ORDER BY p.payment_id DESC";
    echo json_encode(['success'=>true,'data'=>$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
