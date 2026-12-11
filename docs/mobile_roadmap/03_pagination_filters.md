# 03 · Pagination + filters standard

**Goal:** no screen loads a whole table at once. Lists load 10 items, load the next 10 as the user scrolls, and filter on the server.

## Where it stands
| List | Today |
|---|---|
| Recent sales | page of 20, search `q` |
| Customers | page of 20, search `q` |
| Running orders | **all at once** |
| Menu items | **all at once** (see 04) |
| Tables | all (small, fine) |

## API standard (backend)
- **Query:** `?limit=10&cursor=<opaque>` plus filters. `limit` is 1–50, default 10.
- **Response:** `{ data: [...], meta: { nextCursor: string|null, total?: number } }`.
- **Cursor:** the keyset of the sort key (e.g. `id DESC` → last id, base64 JSON). No OFFSET, so inserts while scrolling do not skip or repeat rows.
- **Filters:**

  | Endpoint | Filters |
  |---|---|
  | `GET /sales/recent` | `q` (sale no / customer / phone), `from`, `to` (company dates), `orderType`, `paymentId`, `waiterId`, `status` (paid / due), `counter=mine\|all` |
  | `GET /orders/running` | `q`, `orderType`, `waiterId`, `tableId`, `mine=true` |
  | `GET /customers` | `q`, `hasDue=true` |
  | `GET /catalog/items` | see 04 |
- **Shared helper:** `libs/common/src/pagination.ts`: zod schema + `encodeCursor` / `decodeCursor` + the Kysely `whereKeyset` helper. Every list endpoint uses it.
- **Contract:** add a "Pagination" section to `docs/api-contract.md`. Keep the old `page` parameter working for one release.

## App standard (mobile)
- **List widget:** a `PagedList<T>` in `core/widgets/`.
  - It is backed by a `PagedController<T>` (Riverpod Notifier: items, nextCursor, loading, error, filters).
  - It loads the next page when the user is 300 px from the bottom.
  - Pull-to-refresh resets it.
  - Skeleton rows while the first page loads, an inline "Retry" when a page fails, and an empty state.
- **Filter bar:** a `FilterBar` with chips plus a bottom sheet for date range, order type, payment and waiter. Changing a filter resets the list.
  - The search box debounces for 300 ms.
- **Realtime (task 01):** new items are added at the top; the user's scroll position is not changed.
- **Screens:** Recent Sales, Running Orders, Customer picker and Menu (04) all use `PagedList`.

## Tests
- **Backend:**
  - Cursor paging returns every row exactly once while rows are inserted between pages.
  - Each filter narrows the list correctly.
  - `limit` bounds are enforced.
- **Mobile:**
  - `PagedController` tests: next page, refresh, error then retry, filter reset.
  - A widget test that scrolls to the end and triggers the next load.

## Done when
No list endpoint returns unbounded rows. Every list screen scrolls in pages of 10 with filters. Tests cover paging and filters.

## Status: done (2026-12-11)

**Built**
- **Backend:**
  - `libs/common/src/pagination.ts`: keyset cursor, `limit` 1–50, default 10.
  - Recent sales: cursor + `q` / `from` / `to` / `orderType` / `paymentId` / `waiterId` / `status` / `counter`. The old `?page=` still works.
  - Running orders: cursor, `meta.total` + `q` / `orderType` / `waiterId` / `tableId` / `mine`.
  - Customers: cursor by (name, id), walk-in first, `hasDue`.
  - `test/e2e/paging.mjs` (`pnpm test:paging`, 7 checks).
- **Mobile:**
  - `PagedController`, `PagedList` / `PagedGrid` and `FilterBar`.
  - Recent sales, running orders and the customer picker are paged and filtered.
  - New Customers screen.
  - Realtime events merge page 1 on top without resetting the scroll.

**Verified**
- `pnpm test:paging` 7/7: no row is skipped or repeated while new bills arrive; the filters narrow correctly; the limit bounds hold.
- Flutter: 134 tests.
- Emulator: recent sales payment filter, filter chips, customers list.
