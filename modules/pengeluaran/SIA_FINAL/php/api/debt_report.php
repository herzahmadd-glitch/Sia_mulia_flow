<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php'; header('Content-Type: application/json');
try {
$sql="SELECT si.invoice_id,si.invoice_number,si.supplier_invoice_no,s.supplier_name,po.po_number,
             si.invoice_date,si.due_date,si.total_amount,si.outstanding_amount,si.status,
             CASE WHEN si.outstanding_amount<=0 THEN 0 ELSE GREATEST(DATEDIFF(CURDATE(),si.due_date),0) END AS overdue_days,
             CASE WHEN si.outstanding_amount<=0 THEN 'LUNAS'
                  WHEN si.due_date>=CURDATE() THEN 'BELUM_JATUH_TEMPO'
                  WHEN DATEDIFF(CURDATE(),si.due_date)<=30 THEN '1-30 HARI'
                  WHEN DATEDIFF(CURDATE(),si.due_date)<=60 THEN '31-60 HARI'
                  ELSE '>60 HARI' END AS aging_bucket
      FROM pg_supplier_invoices si JOIN pg_suppliers s ON s.supplier_id=si.supplier_id
      JOIN pg_purchase_orders po ON po.po_id=si.po_id
      WHERE si.status<>'DITOLAK' AND (si.outstanding_amount>0 OR si.status='LUNAS')
      ORDER BY si.due_date ASC,si.invoice_id DESC";
echo json_encode(['success'=>true,'data'=>$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC)]);
} catch(Throwable $e){http_response_code(500);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
