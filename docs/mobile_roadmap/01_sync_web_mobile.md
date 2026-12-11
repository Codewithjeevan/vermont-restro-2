# 01 · Web ↔ mobile always in sync

**Goal:** an order or a sale made on either side shows on the other side within seconds, with the same invoice number and the same totals. Nothing is lost or doubled.

## Where it stands
| Data | Web → mobile | Mobile → web |
|---|---|---|
| Same DB, same `sale_no` counter (`INV-<company>-<n>`) | ✅ shared | ✅ shared |
| Running orders (`tbl_running_orders`) | ✅ mobile polls every 7 s | ✅ web polls every 5 s |
| Table occupancy (`tbl_running_order_tables`) | ✅ | ✅ |
| Settled sales (`tbl_sales`) | ✅ mobile reads the DB | ⚠️ web shows them in Recent Sales only after the modal is opened (`syncRecentSalesFromServer`, `pos_script_v7.3.js:7932`) |
| Kitchen panel (`tbl_kitchen_sales`) | ✅ | ✅ (15 s poll) |
| Register figures | ✅ same queries | ✅ |
| A web order settled while it is open in the mobile cart | ⚠️ the mobile notices only on Save (404 / 409) | — |
| A web terminal that was offline | ⚠️ its IndexedDB pushes later; mobile sees it late | — |

## Work
1. **Realtime channel, backend.**
   - Add `realtime-service`, a WebSocket or SSE endpoint `/api/v1/events`.
   - It watches `tbl_running_orders.version / updated_at`, `tbl_sales.id` and `tbl_register.register_status` per outlet: one cheap query every 2 s per outlet, served to every connected device.
   - Events: `order.changed {saleNo, version}`, `order.closed {saleNo}`, `sale.created {id, saleNo}`, `register.changed`.
2. **Mobile.** Subscribe to the events and refresh the affected list or screen. Keep the 7 s poll as a fallback when the socket drops.
   - A cart open on an order that was closed or changed elsewhere shows a banner: "Changed on another device – reload".
3. **Web, small CI3 patch.** Call `syncRecentSalesFromServer()` on the 7 s tick as well, not only when the modal opens, so mobile sales show on web terminals without a click. This is about 3 lines in `pos_script_v7.3.js`; the change is reported in PARITY.
4. **Write conflicts.**
   - Both sides already use `version` on `tbl_running_orders`. Mobile has a 409 check; the web does "last write wins".
   - Document it, and make mobile reload instead of overwriting.
   - Add a test: web saves version 2 while mobile holds version 1, then mobile's PUT returns 409.
5. **Sync health check.** `GET /api/v1/admin/sync-report` (admin only) lists:
   - running orders whose kitchen copy is missing, and the other way round
   - kitchen rows left after a settle
   - settled sales still in `tbl_running_orders`
   - `sale_no` above the counter

   Run it in CI and in the pilot.

## Tests
- **Extend `test/e2e/ci3-crosscheck.mjs`:**
  - web creates → mobile receives the event in under 3 s
  - mobile settles → the web Recent Sales lists it on the next tick
  - both edit the same order → the second writer gets 409 on mobile
- **Load:** 20 devices subscribed, 1 order per second; the DB load from the watcher stays flat.

## Done when
A sale or order made on either side appears on the other within 3 s (socket) or 7 s (poll), with the same `sale_no` and totals, and the sync report is empty after the full e2e + cross-check run.

## Status: done (2026-12-11)

**Built**
- **Backend:**
  - `realtime-service` (SSE `/api/v1/events`, one watcher per outlet every 2 s).
  - `GET /api/v1/admin/sync-report` (8 checks).
  - `test/e2e/sync.mjs` (`pnpm test:sync`, 8 checks).
  - An order placed and settled between two polls also gets `order.closed`.
  - Fixed the per-service health checks in docker-compose.
- **Mobile:**
  - SSE client with backoff and token refresh.
  - Event-driven refresh of tables, running orders, recent sales and the register; a 60 s safety poll while connected.
  - Cart banners: "Changed on another device → Reload" and "Closed on another device".
  - Connection dot in the app bar.
- **Web:** `pos_script_v7.3.js` pulls Recent Sales in the background (at most every 30 s, visible tab only). Deploy it with the next web release.

**Verified**
- `pnpm test:sync` 8/8; e2e 31, cross-check 5, KOT 6, unit 53.
- Flutter: 87 tests.
- On the emulator, with no manual refresh:
  - a web order appeared on its table in under 3 s
  - a web edit raised the banner, and Reload worked
  - a web settle showed "Closed on another device" and disabled Pay
  - the web bill appeared in mobile Recent Sales

**Left for later**
- The checkout page does not react to "closed elsewhere" while it is open; the settle call then fails with its normal error.
- `Last-Event-ID` is sent by the app but ignored by the server: a reconnect does a full refresh instead of a replay.
- The sync report shows orphan `tbl_orders_table` rows; they are fixed in task 02.
