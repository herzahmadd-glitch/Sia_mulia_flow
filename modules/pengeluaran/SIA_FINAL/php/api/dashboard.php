<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'pengeluaran';
require_once __DIR__ . '/../../../../../config/guard.php';

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    // Kartu ringkasan
    $count = function (string $sql) use ($pdo): int {
        return (int)$pdo->query($sql)->fetchColumn();
    };
    $cards = [
        'pr_diajukan'     => $count("SELECT COUNT(*) FROM pg_purchase_requisitions WHERE status = 'DIAJUKAN'"),
        'po_menunggu'     => $count("SELECT COUNT(*) FROM pg_purchase_orders WHERE status = 'MENUNGGU_APPROVAL'"),
        'po_disetujui'    => $count("SELECT COUNT(*) FROM pg_purchase_orders WHERE status = 'DISETUJUI'"),
        // Nilai PO yang sudah berjalan (bukan draft / dibatalkan)
        'pengeluaran_bahan' => (float)$pdo->query("
            SELECT COALESCE(SUM(total_amount), 0)
            FROM pg_purchase_orders
            WHERE status NOT IN ('DRAFT', 'DIBATALKAN')
        ")->fetchColumn(),
    ];

    // Nilai pembelian 6 bulan terakhir (termasuk bulan ini), dipecah per kelompok status PO
    $start = new DateTimeImmutable('first day of this month');
    $start = $start->modify('-5 months');
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $months = [];
    for ($i = 0; $i < 6; $i++) {
        $m = $start->modify("+$i months");
        $months[$m->format('Y-m')] = [
            'key' => $m->format('Y-m'),
            'label' => $bulan[(int)$m->format('n')] . ' ' . $m->format('y'),
            'menunggu' => 0.0, 'disetujui' => 0.0, 'diterima' => 0.0,
        ];
    }
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(order_date, '%Y-%m') AS ym, status, COALESCE(SUM(total_amount), 0) AS total
        FROM pg_purchase_orders
        WHERE order_date >= ? AND status NOT IN ('DRAFT', 'DIBATALKAN')
        GROUP BY ym, status
    ");
    $stmt->execute([$start->format('Y-m-d')]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (!isset($months[$r['ym']])) continue;
        $grp = match ($r['status']) {
            'MENUNGGU_APPROVAL' => 'menunggu',
            'DISETUJUI', 'DIKIRIM' => 'disetujui',
            default => 'diterima', // SEBAGIAN_DITERIMA, SELESAI
        };
        $months[$r['ym']][$grp] += (float)$r['total'];
    }

    // Status PR (draft tidak dihitung)
    $pr = ['diajukan' => 0, 'diproses' => 0, 'ditolak' => 0];
    foreach ($pdo->query("SELECT status, COUNT(*) AS n FROM pg_purchase_requisitions GROUP BY status") as $r) {
        if ($r['status'] === 'DIAJUKAN') $pr['diajukan'] += (int)$r['n'];
        elseif ($r['status'] === 'DITOLAK') $pr['ditolak'] += (int)$r['n'];
        elseif (in_array($r['status'], ['DISETUJUI', 'DIPROSES', 'SELESAI'], true)) $pr['diproses'] += (int)$r['n'];
    }

    echo json_encode([
        'success' => true,
        'data' => ['cards' => $cards, 'monthly' => array_values($months), 'pr_status' => $pr],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
