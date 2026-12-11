-- One-time cleanup of orphan table bookings (mobile roadmap task 02).
--
-- tbl_orders_table.sale_id means "kitchen sale id" while an order runs and "tbl_sales id"
-- after it is settled. The kitchen-id rows were never deleted, so they pile up and later
-- collide with a bill that has the same id: Sale_model::get_all_tables_of_a_sale_items()
-- (bar panel, get_new_orders) then shows another order's table.
--
-- An orphan = a row whose (sale_id, sale_no) matches no bill and no kitchen order.
-- Safe to run more than once. Keeps a backup table. Run the SELECT first.

-- 1. what will go
SELECT COUNT(*) AS orphan_rows
  FROM tbl_orders_table o
  LEFT JOIN tbl_sales s ON s.id = o.sale_id AND s.sale_no = o.sale_no
  LEFT JOIN tbl_kitchen_sales k ON k.id = o.sale_id AND k.sale_no = o.sale_no
 WHERE s.id IS NULL AND k.id IS NULL;

-- 2. backup, then delete
CREATE TABLE IF NOT EXISTS tbl_orders_table_orphans_backup LIKE tbl_orders_table;
INSERT IGNORE INTO tbl_orders_table_orphans_backup
SELECT o.* FROM tbl_orders_table o
  LEFT JOIN tbl_sales s ON s.id = o.sale_id AND s.sale_no = o.sale_no
  LEFT JOIN tbl_kitchen_sales k ON k.id = o.sale_id AND k.sale_no = o.sale_no
 WHERE s.id IS NULL AND k.id IS NULL;

DELETE o FROM tbl_orders_table o
  LEFT JOIN tbl_sales s ON s.id = o.sale_id AND s.sale_no = o.sale_no
  LEFT JOIN tbl_kitchen_sales k ON k.id = o.sale_id AND k.sale_no = o.sale_no
 WHERE s.id IS NULL AND k.id IS NULL;
