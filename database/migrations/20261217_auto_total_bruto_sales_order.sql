-- Otomatisasi total bruto Sales Order pada tingkat database.
-- Aman dijalankan ulang: trigger dengan nama yang sama dihapus lalu dibuat ulang.
-- Tidak menghapus atau mengubah data transaksi yang sudah ada.

DROP TRIGGER IF EXISTS trg_pd_so_detail_ai_total_bruto;
DROP TRIGGER IF EXISTS trg_pd_so_detail_au_total_bruto;
DROP TRIGGER IF EXISTS trg_pd_so_detail_ad_total_bruto;

DELIMITER $$

CREATE TRIGGER trg_pd_so_detail_ai_total_bruto
AFTER INSERT ON pd_sales_order_detail
FOR EACH ROW
BEGIN
    UPDATE pd_sales_order
       SET total_bruto = (
           SELECT COALESCE(SUM(subtotal), 0)
             FROM pd_sales_order_detail
            WHERE no_so = NEW.no_so
       )
     WHERE no_so = NEW.no_so;
END$$

CREATE TRIGGER trg_pd_so_detail_au_total_bruto
AFTER UPDATE ON pd_sales_order_detail
FOR EACH ROW
BEGIN
    UPDATE pd_sales_order
       SET total_bruto = (
           SELECT COALESCE(SUM(subtotal), 0)
             FROM pd_sales_order_detail
            WHERE no_so = OLD.no_so
       )
     WHERE no_so = OLD.no_so;

    IF NEW.no_so <> OLD.no_so THEN
        UPDATE pd_sales_order
           SET total_bruto = (
               SELECT COALESCE(SUM(subtotal), 0)
                 FROM pd_sales_order_detail
                WHERE no_so = NEW.no_so
           )
         WHERE no_so = NEW.no_so;
    END IF;
END$$

CREATE TRIGGER trg_pd_so_detail_ad_total_bruto
AFTER DELETE ON pd_sales_order_detail
FOR EACH ROW
BEGIN
    UPDATE pd_sales_order
       SET total_bruto = (
           SELECT COALESCE(SUM(subtotal), 0)
             FROM pd_sales_order_detail
            WHERE no_so = OLD.no_so
       )
     WHERE no_so = OLD.no_so;
END$$

DELIMITER ;

-- Backfill header lama yang memiliki detail.
UPDATE pd_sales_order so
   SET so.total_bruto = (
       SELECT COALESCE(SUM(d.subtotal), 0)
         FROM pd_sales_order_detail d
        WHERE d.no_so = so.no_so
   )
 WHERE EXISTS (
       SELECT 1 FROM pd_sales_order_detail d WHERE d.no_so = so.no_so
 );
