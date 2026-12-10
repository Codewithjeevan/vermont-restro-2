# 08 · Invoice (bill) thermal printing

**Goal:** the customer bill prints on the counter's thermal printer, as on the web. Today mobile shares or prints a PDF through the OS dialog.

## Web behaviour
- **Settings:** `tbl_counters.invoice_printer_id` and `bill_printer_id`; `tbl_companies.printing_invoice` and `print_server_url_invoice`.
- **Direct printing:** `Authentication::printSaleByAjax` builds the content for the print server's `print_receipt` (`print_type=Invoice`), or `print_receipt_bill` for a pre-payment "Bill".
- **Extras:** QR to `invoice/<random_code>`, logo, and a cash-drawer kick when `open_cash_drawer_when_printing_invoice`.

## Work
- **Backend:** `GET /sales/{id}/print` and `GET /orders/{saleNo}/bill`. They return a ticket like the KOT batch, with `legacy` = the exact `printSaleByAjax` content and the counter's printer settings.
- **Mobile:** reuse the KOT printing paths (print server / direct ESC/POS / PDF):
  - an ESC/POS receipt layout with totals, taxes, payments, footer and QR (ESC/POS `GS ( k`)
  - the cash-drawer pulse (`ESC p`)
  - auto-print after settle (a setting), a "Print bill" action on running orders, and "Reprint" on the receipt
- **Test:** extend `kot-print.mjs` → `print.mjs`: an invoice through the real print server to the fake printer; check the totals text, the QR bytes and the drawer pulse.

## Done when
A bill prints on the counter printer from mobile through both routes, and the content matches the web's print.
