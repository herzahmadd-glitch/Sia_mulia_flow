<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php'; header('Content-Type: application/json');
try {
$sql="SELECT po.po_id,po.po_number,po.order_date,pr.pr_number,s.supplier_name,
             COUNT(DISTINCT pod.po_detail_id) AS total_items,COALESCE(SUM(pod.quantity),0) AS total_qty,
             po.subtotal,po.tax_amount,po.total_amount,po.status
      FROM pg_purchase_orders po LEFT JOIN pg_purchase_requisitions pr ON pr.pr_id=po.pr_id
      JOIN pg_suppliers s ON s.supplier_id=po.supplier_id
      LEFT JOIN pg_purchase_order_details pod ON pod.po_id=po.po_id
      GROUP BY po.po_id,po.po_number,po.order_date,pr.pr_number,s.supplier_name,po.subtotal,po.tax_amount,po.total_amount,po.status
      ORDER BY po.order_date DESC,po.po_id DESC";
echo json_encode(['success'=>true,'data'=>$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC)]);
} catch(Throwable $e){http_response_code(500);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
