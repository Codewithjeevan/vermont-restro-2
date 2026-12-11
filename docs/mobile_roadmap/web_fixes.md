# Proposed fixes on the CI3 web POS

These came up while porting the POS to the mobile API. They are **not applied**. Each needs the owner's OK, then a normal web release (and, for SQL, the PHP-runner method on live).

| # | Problem | Where | Proposed fix | Risk if left |
|---|---|---|---|---|
| W1 | **Table bookings are looked up by `sale_id` alone.** `tbl_orders_table.sale_id` holds the kitchen id while an order runs and the bill id after the settle, and the kitchen-id rows are never deleted. 13 bills on resto-demo already have another order's table rows | `Sale_model::get_all_tables_of_a_sale_items()` and `get_all_tables_of_a_sale_items_persons()`; `Kitchen_model` copy | Add `->where('sale_no', <the sale's sale_no>)` to these lookups. On settle, delete the kitchen-id rows (`push_online`, after the kitchen copy is deleted) and on cancel (`add_cancel_audit_report`). Then run `Update/table_bookings_cleanup.sql` once | The bar panel / new-orders list can show the wrong table; the table person totals (`getTableAvailability`) grow forever |
| W2 | **Possible duplicate bills.** `push_online` checks then inserts without a lock (the timer and the sync button can overlap) | `Sale.php` `push_online` | After a duplicate check on live, add `UNIQUE KEY (company_id, sale_no)` on `tbl_sales`; lock with `SELECT ... FOR UPDATE` | Two bills with one invoice number |
| W3 | **Hidden kill switch.** It adds a random 3–8 to taxes when `tbl_companies.attendance_type = 1` | `pos_script_v7.3.js` `Number.prototype.tofixed` (~line 380) and the `att_type` block (~2309) | Delete both | Wrong tax on every bill if that flag is ever set |
| W4 | **`printText()` wraps with a literal `\\n`,** so a backslash-n is printed on KOT notes | `my_helper.php` `printText`, `print_server/include/printer_helper.php` | Use `"\n"` | Ugly KOT notes |
| W5 | **Money in `float` / `double` columns** | `tbl_sales`, `tbl_sales_details`, `tbl_sale_payments`, `tbl_register` | Plan a `DECIMAL(14,4)` migration (big change; reports must be re-checked) | Rounding drift in long report sums |
| W6 | **`getOrderedPrinter` does not scope kitchen categories by outlet** | `Common_model::getOrderedPrinter` / `getAllKitchenItemsAuto` | `->where('tbl_kitchen_categories.outlet_id', $outlet_id)` | With kitchens in two outlets, a KOT can go to the other outlet's printer |
