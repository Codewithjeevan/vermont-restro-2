# Mobile roadmap: pending work

Written 2026-12-10. Base plan: `../mobile_app_plan.md`.

We take **one file at a time**: read it, build it, test it, mark it done here, commit and push. Every file names its repos (backend = `vermont-resto-backend`, mobile = `vermont-resto-mobile`, web = `vermont-restro-2`).

| # | Task | Repos | Priority | Status |
|---|---|---|---|---|
| 01 | [Web ↔ mobile always in sync](01_sync_web_mobile.md) | backend, mobile, web | P0 | **done** 2026-12-11 |
| 02 | [Data / type audit and ID consistency fixes](02_data_type_audit.md) | backend, web | P0 | **done** 2026-12-11 (web fixes proposed: [web_fixes.md](web_fixes.md)) |
| 03 | [Pagination + filters standard (10 per page, infinite scroll)](03_pagination_filters.md) | backend, mobile | P0 | **done** 2026-12-11 |
| 04 | [Menu: lazy loading + list / grid / compact views](04_menu_lazy_load_views.md) | backend, mobile | P0 | **done** 2026-12-11 |
| 05 | [App shell: sidebar with user, outlet, counter](05_sidebar_app_shell.md) | mobile | P0 | **done** 2026-12-11 |
| 06 | [Split bill, refund, edit a settled bill](06_split_refund_edit.md) | backend, mobile | P1 | todo |
| 07 | [Promotions, combos, loyalty, multi-currency, partner prices](07_promotions_loyalty_currency.md) | backend, mobile | P1 | todo |
| 08 | [Invoice (bill) thermal printing](08_invoice_printing.md) | backend, mobile | P1 | todo |
| 09 | [Waiter mode + kitchen display](09_waiter_kitchen.md) | backend, mobile | P2 | todo |
| 10 | [Offline mode](10_offline_mode.md) | backend, mobile | P2 | todo |
| 11 | [Languages, RTL, PDF fonts](11_i18n_rtl_fonts.md) | mobile | P2 | todo |
| 12 | [Security, monitoring, hardening](12_security_monitoring.md) | backend, mobile | P1 | **done** 2026-12-11 (sign-off at go-live) |
| 13 | [Hosting, go-live, app stores](13_go_live.md) | all | P0 (blocked on owner) | todo: waits until a server is bought (owner, 2026-12-11) |

Order of work: 01 → 02 → 03 → 04 → 05. These are the ones the owner asked for, and they touch the same screens. Then 12 and 13 to go live, then 06, 07, 08, then the rest.

## Definition of done (every task)
- **Backend:**
  - `pnpm lint && pnpm typecheck && pnpm test` pass.
  - `pnpm test:e2e`, `pnpm test:crosscheck` and `pnpm test:kot` pass against the dev DB copy (`resto_mobile_dev`).
  - New behaviour has its own test.
- **Mobile:**
  - `flutter analyze` is clean and `flutter test` passes.
  - The flow has been clicked through on the Android emulator against the local API.
- **Web parity:** whatever mobile writes still opens, prints, edits and reports on the CI3 web POS.
- **Docs:** `docs/api-contract.md` is updated in the same commit. `docs/PARITY.md` lists any new difference from the web.
- **Live data:** nothing touches a live database without the owner's go-ahead.
