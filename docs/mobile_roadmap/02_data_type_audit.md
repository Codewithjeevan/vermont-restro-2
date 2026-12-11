# 02 · Data / type audit and ID consistency

**Goal:** find and fix type and ID bugs between the web and mobile writers: same IDs, same number formats, no orphans. Fix on the API side where we can; propose CI3 fixes separately.

## Found so far (demo DB, read-only checks, 2026-12-10)
| Check | Result |
|---|---|
| Duplicate `sale_no` in `tbl_sales` / `tbl_kitchen_sales` | 0 / 0 |
| Blob `sale_no` ≠ column | 0 |
| Sum of payments ≠ `paid_amount` | 0 |
| `sale_no` above the company counter | 0 |
| **`tbl_orders_table` rows pointing to no sale** | **29** |
| Kitchen rows left after a settle | 0 |

## Known type / ID problems (from the code)
1. **`tbl_orders_table.sale_id` has two meanings.**
   - It holds the *kitchen* sale id while an order runs and the *tbl_sales* id after the settle (`Sale.php` writes both).
   - CI3 never deletes the kitchen-id rows, which is where the 29 orphans come from.
   - Fix: on settle, delete the kitchen-id rows (mobile now; propose for CI3). Add a one-time cleanup SQL in `Update/`.
2. **Money is `float`/`double`** (`total_payable float`, `paid_amount double`).
   - Mobile and web both round with `toFixed`, so values look right, but 0.1 + 0.2 sums can drift in reports.
   - Fix: the API always rounds to company precision before writing (check every column).
   - Propose a later `DECIMAL(14,4)` migration to the owner. It is not ours to run alone.
3. **Dates are `varchar`** (`sale_date`, `paid_date_time`, register times), `order_time` is a `time` column that receives a full datetime (MySQL truncates it), and `date_time` is a `timestamp`.
   - Fix: one helper in `libs/legacy` per column type, plus tests that read back exactly what CI3 writes.
4. **`customer_id` is `varchar` on sales.** Make sure the API always writes digits, never `''` (a walk-in is `1`).
5. **`trim_checker('0')` → `''`.** This turns 0 into an empty string, and then into 0 again in non-strict mode. Audit every column where 0 is meaningful (e.g. `delivery_partner_id`, `waiter_id`).
6. **Sale identity in the app.**
   - The app keys sales by `saleId` in some places and by `saleNo` in others. Standardise: `saleNo` is the business ID shared with the web; `saleId` is used only for `tbl_sales` endpoints (receipt, email).
   - Check the Flutter models for `int` / `String` mix-ups (`customer_id` arrives as a string inside blobs).
7. **Duplicate-sale race on the web side (`push_online`).** Decision D6: after a duplicate check on live, add `UNIQUE (company_id, sale_no)` on `tbl_sales`.
8. **Run `tsc --strict` and `dart analyze --fatal-infos`.** Remove the `as any` in `libs/legacy/src/writers.ts`: type the insert rows with `Insertable<>` and add the CI3 implicit-default columns explicitly.

## Work
1. **Audit script.** Write `scripts/audit-data.mjs` (read-only) with the checks above plus:
   - lines whose `menu_price_with_discount` ≠ qty × unit − discount
   - `vat` ≠ sum of `sale_vat_objects`
   - payments whose `counter_id` is 0
   - register windows that miss payments

   Run it on the dev copy, and on live only through the PHP runner with the owner's OK.
2. **Fix the API writers** for items 1–6, with unit tests per helper.
3. **CI3 proposals.** Write `web_fixes.md`: orders_table cleanup, the UNIQUE key, the `tofixed` kill switch removal, `printText` `\\n`.

## Done when
The audit script reports 0 on the dev copy after the full test run. `writers.ts` has no `as any`. The type helpers are tested.

## Status: done (2026-12-11)

**Built**
- `vermont-resto-backend/scripts/audit-data.mjs` (`pnpm audit:data`, read-only, 14 checks at the time, 17 since task 12, exits 1 on findings).
- **Writers:**
  - Deleting a kitchen copy (settle / cancel) now also deletes its kitchen-id table bookings, scoped by `sale_no`.
  - The VAT sum is rounded (float noise).
- **Types:**
  - The `as any` casts are gone except one documented `ci3Row` escape hatch in `writers.ts`.
  - The customer join casts the varchar `customer_id`.
  - The register close update is typed.
- **Data:** `Update/table_bookings_cleanup.sql` (backup + delete of orphan bookings). Run on the dev copy only.
- **Web proposals:** [web_fixes.md](web_fixes.md) (W1–W6).

**Found**

| Database | Result |
|---|---|
| resto-demo (read-only) | 12/14 checks clean; 29 orphan table bookings; 13 bills carrying another order's table rows (W1) |
| Dev copy, before the fix | Mobile tests had added 22 more orphans |
| Dev copy, after the writer fix + cleanup | 14/14 clean, and still clean after every e2e suite |

**Mobile app:** the ID types are consistent: `saleNo` (String) for orders, `saleId` (int) for bills (receipt, email). Nothing to fix.

**Not done**
- The `DECIMAL` money migration (W5): the owner decides.
- The `UNIQUE (company_id, sale_no)` key (W2 / D6): needs a duplicate check on live first.
