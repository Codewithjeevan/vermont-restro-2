# 04 · Menu: lazy loading + list / grid / compact views

**Goal:** the POS opens fast even with thousands of items. Items load per category or search, 10 at a time. The user can switch between list, grid and compact views.

## Where it stands
- `GET /catalog/menu` returns **every** item, variation and modifier of the outlet in one response.
- It is cached with an ETag, and the app shows it as a grid only.

## Backend
Split the bundle:

| Endpoint | Returns |
|---|---|
| `GET /catalog/categories` | `id, name, sortOrder, itemCount` (ETag) |
| `GET /catalog/items?categoryId=&q=&limit=10&cursor=&veg=&bar=` | Paged items with `prices` and `hasVariations` / `hasModifiers` flags, but no variation or modifier bodies |
| `GET /catalog/items/{id}` | Full detail: variations, modifiers (with prices and taxes), photo |
| `GET /catalog/items/popular?limit=10` | Most sold at the outlet (from `tbl_sales_details`), for the "Popular" tab |

- **Search:** `name LIKE` + `code` + `alternative_name`, ranked so a prefix match comes first.
- **Same price rules:** outlet prices and allowed menus come from the same rules as today (`libs/legacy/menu.ts`, refactored so they apply per item).
- **Keep `GET /catalog/menu`:** it stays for one release, but is no longer used by the app.

## Mobile
- **Menu screen:**
  - category chips (from categories)
  - a **Popular** tab first
  - `PagedList` / `PagedGrid` of items (10 per page, infinite scroll)
  - server search with a 300 ms debounce
- **Item sheet:** fetches `GET /catalog/items/{id}` when it opens, and keeps the last 50 in a memory cache.
- **View switch** in the app bar, remembered per device:
  - **Grid (box):** cards with photo, name and price (2 columns on phones, 4–6 on tablets)
  - **List:** rows with a thumbnail, name, alt name, price and veg/bar badges
  - **Compact:** text-only dense rows for fast cashiers (name + price, tap to add 1)
- **Images:** lazy, with `cacheWidth`, a placeholder icon when there is no photo, and a disk cache.
- **Offline / slow network:** the last opened pages of each category stay in a small local cache so the menu still shows after a restart. Prices are always re-quoted by the server.

## Tests
- **Backend:**
  - Paging per category returns the same set as the old bundle (a parity test against `loadOutletMenu`).
  - Search ranking.
  - The detail endpoint returns the same prices and taxes as the bundle.
- **Mobile:**
  - The view mode persists.
  - Switching category resets paging.
  - Adding to the cart from each view gives the same cart line.

## Done when
The first menu paint shows only categories and 10 items. Scrolling and search load more. The three views work on phone and tablet. Cart totals stay identical to before (the e2e quote checks pass).

## Status: done (2026-12-11)

**Built**
- **Backend:**
  - `GET /catalog/categories` (with ETag), `/catalog/items` (paged, search ranked prefix-first), `/catalog/items/{id}` (a variation id resolves to its parent, with `selectedVariationId`), `/catalog/items/popular`.
  - The outlet menu is cached 30 s per outlet.
- **Mobile:**
  - Popular / All / category chips, 10 items per page, server search across categories.
  - The item sheet loads its detail on open, with an LRU cache of 50.
  - Grid / List / Compact views, remembered per device. Compact adds an item with one tap.
  - Images load lazily.
  - Categories and page 1 are cached for offline / restart.
  - The old bundle code is removed.

**Verified**
- `pnpm test:paging`: the paged menu equals the bundle in every category, with the same prices; detail and taxes match.
- On the emulator:
  - Popular → All → list → compact views
  - infinite scroll past page 1
  - the "kinza" search returning 7 results across categories
  - quick-add → cart quote AED 6.00 → paid

**Left**
- Image disk cache: it needs a new package.
- Translations of the new strings (ar / fr / es are English copies).
