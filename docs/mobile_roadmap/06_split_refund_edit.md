# 06 · Split bill, refund, edit a settled bill

**Goal:** the three cashier actions the web has and mobile v1 left out.

## Split bill
- **Web behaviour:**
  - The split bills of `INV-1-42` are numbered `INV-1-42-01` … (`getPad`).
  - Each one goes through `push_online` as its own sale.
  - The parent's totals drop only in IndexedDB.
- **API:** `POST /orders/{saleNo}/split {parts: [{lines: [{lineIndex, qty}], payments}]}`.
  - Writes one `tbl_sales` row per part with `<saleNo>-NN`, in one transaction.
  - Updates the running order (lines left), or closes it when nothing is left.
- **App:** a split screen where lines are dragged to bills 1…n (or split equally into N), then each bill is paid.

## Refund
- **Web:** `Sale::refund` / `saveRefundItems` (`Sale.php:158-298`); uses `total_refund` and `refund_payment_id`.
  - Register close subtracts refunds per method.
- **API:** `POST /sales/{id}/refund {lines: [{detailId, qty}], paymentId, reason}`, with permission `refund` (module 123), audit logged.
- **App:** from the receipt → Refund → pick lines → confirm.

## Edit a settled bill
- **Web (commit 3e0b1f68):** keeps the sale number, `random_code`, timestamps and payment rows' time and counter; payments are re-validated.
- **API:** `PUT /sales/{id}`. Port the `push_online` edit path (`FOR UPDATE`, `validEditedPayments`, keep original times, `modified='Yes'`).
- **App:** "Edit bill" on the receipt (admin/manager) → cart in sale-edit mode → pay again.

## Tests
- Cross-check each action with the web: a web-made split / refund / edit shows on mobile and the reverse.
- Register close totals match the web for a day containing all three.

## Done when
All three work from the app and the cross-check passes.
