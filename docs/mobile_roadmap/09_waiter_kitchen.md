# 09 · Waiter mode + kitchen display

## Waiter mode
- **Web rules:**
  - Waiters need no register.
  - Their orders reach the cashier through the `tbl_kitchen_sales` pull flags (`pull_update*`, `is_update_*`, `order_receiving_id`) and `Sale::getWaiterOrders`.
  - Waiters can't settle.
- **App:**
  - When the designation is Waiter, the app opens on tables / new order.
  - There is no register screen and no Pay, only "Send to kitchen" and "Request bill".
- **API:**
  - Set the cashier hand-off flags exactly as `add_kitchen_sale_by_ajax` does for non-admins (`order_receiving_id`, `order_receiving_id_admin` — already written).
  - Add the notification feed `GET /notifications` from `tbl_notifications` (order ready, order deleted). Push it over realtime (01).

## Kitchen display (KDS)
- **Web:** `Kitchen.php` (`get_new_orders_ajax`, `update_cooking_status_ajax`); items go New → Started Cooking → Done, with `cooking_start_time` and `cooking_done_time`.
- **App:** a tablet KDS mode (for users with access to module 98):
  - order cards per kitchen
  - tap an item to start or finish it
  - realtime updates and a sound on new orders
- **API:** `GET /kitchen/{kitchenId}/orders` and `POST /kitchen/items/{detailId}/status`. Use the same columns and notifications as the web so the web KDS and mobile KDS agree.

## Done when
- A waiter can take a table order on a phone and the cashier's web POS receives it.
- A kitchen tablet runs the KDS side by side with the web KDS.
