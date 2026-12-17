-- Perbaikan nilai Total Bruto Sales Order pada Siklus Pendapatan.
-- Jalankan satu kali melalui phpMyAdmin > database sia_mulia_flow > tab SQL.
-- Nilai bruto dihitung ulang dari SUM(subtotal) seluruh detail Sales Order.
-- Sales Order tanpa detail tidak diubah.

UPDATE pd_sales_order AS so
INNER JOIN (
    SELECT no_so, COALESCE(SUM(subtotal), 0) AS total_bruto_hitung
    FROM pd_sales_order_detail
    GROUP BY no_so
) AS detail_total ON detail_total.no_so = so.no_so
SET so.total_bruto = detail_total.total_bruto_hitung;

-- Pemeriksaan hasil setelah update:
SELECT
    so.no_so,
    so.tanggal,
    so.total_bruto AS total_bruto_header,
    COALESCE(SUM(sod.subtotal), 0) AS total_bruto_detail,
    so.total_bruto - COALESCE(SUM(sod.subtotal), 0) AS selisih
FROM pd_sales_order AS so
LEFT JOIN pd_sales_order_detail AS sod ON sod.no_so = so.no_so
GROUP BY so.no_so, so.tanggal, so.total_bruto
ORDER BY so.tanggal DESC, so.no_so DESC;
