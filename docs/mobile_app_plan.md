# Vermont Resto Mobile: Plan (Node.js API + Flutter)

> Source requirement: `Research/mobile_application_architecture.html` (three layers: existing CI3 + MySQL, a new Node.js API, a Flutter app).
> Base system: this repo (`vermont-restro-2`, iRestora PLUS v7.3 on CodeIgniter 3).
> New repos: **`vermont-resto-backend`** (Node.js microservices) and **`vermont-resto-mobile`** (Flutter, Android and iOS).
> Status (2026-12-10): Phases 0–4 built and tested on a dev DB copy. The Flutter app (Phases 5–6) is in progress. Phases 7–8 (pilot, stores) are open.
>
> **Defaults used until the owner decides** (section 10):
> - D2: Riverpod.
> - D3: all three order types; split bill and refund are deferred.
> - D4: pay-after-eating mode (`pre_or_post_payment = 1`), plus quick take-away sale.
> - D5: online only.
> - D6: no UNIQUE key yet; the API guards with locks and idempotency.
>
> **Pending work, one file per task:** [`mobile_roadmap/00_INDEX.md`](mobile_roadmap/00_INDEX.md).
>
> **Still open:** D1 (hosting / remote MySQL) and D7 (app identity). Backend details: `vermont-resto-backend/README.md` and `docs/PARITY.md`.

---

## 0. Rules that hold for the whole project

1. **CI3 stays the owner of the database.** Node only *adds* tables (prefix `mob_`). It never changes or drops a CI3 column, and CI3 code is not changed for the mobile app unless the plan says so.
2. **What mobile writes must match what CI3 writes.** A sale made on mobile has to open, reprint, edit, refund and appear in reports on a CI3 terminal, exactly like a web POS sale. This parity rule matters more than anything else in the plan (section 6).
3. **Flutter never talks to MySQL.** Mobile → API Gateway (HTTPS) → services → MySQL.
4. **The server is the authority.** Totals, tax, permissions, outlet and register checks are all done on the server. Today CI3 trusts the browser for most of this; Node does not.
5. **Scope comes from the token, never from the request body:** `company_id`, `outlet_id`, `user_id` and `counter_id`.

---

## 1. Facts about the current system that drive the design

These come from reading the CI3 code (file:line references are in this repo).

### 1.1 Login and users
- `tbl_users.email_address` is used as a free-text **username** (values like `Admin`, `CASHIER`). Phone is not a login field.
- Passwords are **unsalted MD5** (`Authentication.php:174`). Node has to verify with MD5. Node must **not** rehash into `tbl_users.password`, because CI3 web login would then stop working.
- PIN login uses `tbl_users.login_pin` (4 digits, unique across all companies). It has no company filter and no password. **A 4-digit global PIN is easy to brute-force over an open API**, so mobile PIN login is only allowed on a paired device (section 5.3).
- Checks to replicate, in order: user `del_status='Live'`, `active_status='Active'`, company Live and `is_active=1`, subscription check (`Authentication.php:190-223`: `is_block_all_user`, `payment_histories` + `access_day`; skipped for company 1).
- Mobile also checks `will_login='Yes'`. Web login skips this check, but the old waiter API does it.
- Permissions: if `role='Admin'` the user can do everything. Otherwise access comes from `tbl_role_access` → `tbl_access.function_name` + `parent_id`. POS module = `73`. Gates: `pos_1` (open POS), `pos_4` (discount), `pos_21` (close register), and so on. **CI3 enforces most of these only in the browser. Node enforces all of them on the server.**

### 1.2 Company and outlet
- All settings are one row in `tbl_companies`: currency, `precision`, separators, `zone_name`, `date_format`, tax (`collect_tax`, `tax_type` where 1 = exclusive, `tax_is_gst`, `tax_setting` JSON), `service_*`, `delivery_*`, `is_rounding_enable`, `pre_or_post_payment`, defaults, loyalty settings.
- Outlets a user can see: Admin sees every Live outlet of the company. Other users see `FIND_IN_SET(id, tbl_users.outlets)`.
- CI3 does **not** check that the selected outlet belongs to the user. Node must check it.
- `language_manifesto` (stored ROT13) switches on multi-outlet mode. Per-outlet menus and prices (`tbl_outlets.food_menus` CSV, `food_menu_prices` JSON `{"tmp<id>":"dine||take||delivery"}`) apply only in multi-outlet mode.
- Timezone: CI3 uses the **first Live company's** `zone_name` for everyone. Node writes times in the same zone, so mobile data and web data line up.

### 1.3 Register
- `tbl_register`: `register_status` 1 = open, 2 = closed. A register belongs to an **outlet + counter**, not to a user. Opening amounts are entered per payment method and stored in `opening_details` (JSON `"id||name||amount"`).
- Payments, expenses and purchases are linked to a register by `counter_id` + `outlet_id` + a time window, **not by register id**. So every `tbl_sale_payments` row needs the right `counter_id` and `date_time`.
- Close (`Sale.php:4016-4118`): refuse while any order is unsettled. Otherwise, per payment method: `open + sales + due_receive + mess − purchase − due_payment − expense − refund`. Write the totals and set status 2. There is no counted-cash or variance input today.
- Waiters do not need an open register.

### 1.4 POS and sale save
- Invoice number: `INV-<company_id>-<n>`, reserved atomically from `tbl_sale_no_counters` (`my_helper.php:483`). Exactly one number per order, reserved on the server when the order is placed. **Never offline.** Split bills use `<sale_no>-NN`.
- An order is written in **two copies**:
  - **Running / kitchen copy** (on Place Order): `tbl_kitchen_sales` + `_details` + `_details_modifiers`, `tbl_orders_table`, `tbl_running_orders` (JSON mirror with `version`), `tbl_running_order_tables`. `order_status=1`.
  - **Billing copy** (on settle): `tbl_sales` (`order_status=3`) + `tbl_sales_details` + `_modifiers` + `tbl_sale_payments` + `tbl_sale_consumptions*` (this is the stock deduction: stock is calculated from consumptions, never decremented). Then the kitchen rows are deleted (when `pre_or_post_payment=1`), and the running-order mirror is removed.
- `tbl_sales.self_order_content` holds the **full cart JSON**. CI3 reads it back for Recent Sales, edit, and running orders. **Mobile must write this blob in exactly the CI3 shape** (shape in `pos_script_v7.3.js:9053-9398`).
- Totals are computed in the browser today (`pos_script_v7.3.js:11958-12205`): item discount, modifiers, cart discount (fixed or %), VAT per tax name (exclusive `pct*amt/100` or inclusive `amt − amt/(1+pct/100)`), service or delivery charge (only when it matches the order type), tips, rounding. Node ports this as a pricing library.
- Order types: 1 Dine-in, 2 Take-away, 3 Delivery. Payment ids: 1 = Cash (multi-currency), 5 = Loyalty points.
- Known CI3 problems Node must not copy: `push_online` check-then-insert without a lock (two pushes can create two sales), lookups by `sale_no` without a `company_id` filter, times taken from the client.
- Legacy endpoints that must **not** be used as a reference: `Waiter_app.php`, `IR_api.php` (no auth, returns password hashes, old `sale_no` format), `Sale::Save`, `add_sale_by_ajax_split`, `update_order_status_ajax`.

### 1.5 Real time
- There are no sockets. Everything polls: POS every 7 s, running orders every 5 s, kitchen every 15 s. Sync goes through flag columns on `tbl_kitchen_sales` and `tbl_running_orders.version`.
- Mobile v1 also polls. A later real-time service can watch `version` / `updated_at` and push to mobile over WebSocket or SSE.

### 1.6 Hosting (from the live-deploy notes)
- Live is GoDaddy cPanel shared hosting: FTP only, no shell. **Remote MySQL is refused (error 1130, host not allowed).** Node cannot run there. → Open decision D1.

---

## 2. Target architecture

```
┌────────────────────────── Flutter app (Android / iOS) ──────────────────────────┐
│ Login · Outlet · Register · POS (tables, menu, cart, checkout) · Receipt · Logout│
└───────────────────────────────┬─────────────────────────────────────────────────┘
                                │ HTTPS  /api/v1/*   (JWT access + refresh)
                    ┌───────────▼────────────┐
                    │      api-gateway       │  TLS, routing, rate limit, CORS,
                    │  (NestJS / Fastify)    │  request-id, size limits, /health
                    └───┬───────┬───────┬────┘
        ┌───────────────┼───────┼───────┼─────────────────┬────────────────┐
┌───────▼──────┐ ┌──────▼─────┐ ┌▼─────────────┐ ┌─────────▼──────┐ ┌───────▼───────┐
│ auth-service │ │ org-service│ │register-svc  │ │ catalog-service│ │ order-service │
│ login, PIN,  │ │ outlets,   │ │ open/close,  │ │ menu, prices,  │ │ sale_no, run- │
│ tokens, perms│ │ counters,  │ │ status,      │ │ modifiers, tax,│ │ ning orders,  │
│ devices      │ │ settings,  │ │ summary      │ │ tables, cust-  │ │ settle, sales,│
│              │ │ pay methods│ │              │ │ omers, promos  │ │ receipt, email│
└───────┬──────┘ └──────┬─────┘ └──────┬───────┘ └────────┬───────┘ └───────┬───────┘
        └───────────────┴──────────────┴──────────┬───────┴─────────────────┘
                                                  │ mysql2 pool (per-service DB user)
                                   ┌──────────────▼──────────────┐      ┌───────────────┐
                                   │   MySQL (shared with CI3)   │◄─────│ CI3 web POS    │
                                   │   tbl_*  +  new mob_*       │      │ (unchanged)    │
                                   └─────────────────────────────┘      └───────────────┘
                     Redis (later): cache for the menu, rate-limit store, events for the realtime-service
```

### 2.1 What "microservices" means here, and its limits
- Every service in `apps/` is its own NestJS app with its own Docker image. Each can be deployed and scaled on its own.
- All services **share one legacy database**, because CI3 owns it. To keep this clean:
  - **One writer per table** (matrix in 2.3). Any service may *read* a table, through the shared `libs/db` repositories.
  - **Separate MySQL user per service**, with `GRANT`s matching the matrix where hosting allows it. Then the database itself enforces ownership.
  - **No synchronous chains between services on the hot path.** For example, order-service checks the open register by reading `tbl_register` through a shared repository, not by calling register-service over HTTP. Calls between services exist only for commands (none needed in v1).
- Phase 1 runs all services under one `docker-compose`. If hosting is tight (D1 option c), the same code can run as **one process** (`apps/monolith` imports every module) without a rewrite. The service boundaries are module boundaries first and deployment boundaries second.

### 2.2 Services
| Service | Owns | Main endpoints (section 4) |
|---|---|---|
| `api-gateway` | nothing (stateless) | proxies `/api/v1/{auth,me,outlets,register,catalog,customers,orders,sales}` |
| `auth-service` | `mob_refresh_tokens`, `mob_devices`, `mob_login_attempts` | login, PIN login, refresh, logout, me, device pairing |
| `org-service` | none (read-only on `tbl_companies`, `tbl_outlets`, `tbl_counters`, `tbl_payment_methods`) | outlets, select outlet, counters, POS settings |
| `register-service` | `tbl_register` | current, open, summary, close |
| `catalog-service` | `tbl_customers` (create/update only) | menu bundle, tables + occupancy, customers |
| `order-service` | `tbl_sale_no_counters`, `tbl_kitchen_sales*`, `tbl_running_orders`, `tbl_running_order_tables`, `tbl_orders_table`, `tbl_sales*`, `tbl_sale_payments`, `tbl_sale_consumptions*`, `tbl_email_queue` (insert), `tbl_audit_logs` (insert), `tbl_notification_bar_kitchen_panel` (insert), `mob_idempotency_keys` | quote, place order, update order, cancel, settle, running orders, recent sales, receipt, email bill |
| `realtime-service` (phase 2+) | none | WebSocket/SSE that pushes running-order and kitchen changes |

### 2.3 Write-ownership matrix (CI3 also writes all `tbl_*` tables)
- Node writes only the tables listed in the "Owns" column above.
- Everything else (`tbl_food_menus`, `tbl_users`, roles, settings and so on) is **read-only from Node** in v1. Admin features stay in CI3.

### 2.4 Backend tech stack
| Concern | Choice | Why |
|---|---|---|
| Runtime | Node.js 22 LTS, TypeScript (strict) | LTS, type safety |
| Framework | **NestJS 11 monorepo mode** (`apps/` + `libs/`) on the Fastify adapter | Industry-standard modules/DI/guards; monorepo mode suits microservices that share libraries |
| DB access | **mysql2 + Kysely** (type-safe query builder), types generated from the live schema with `kysely-codegen` | The legacy schema has varchar dates, `0000-00-00` values, float money, CSV and JSON-in-text columns. A full ORM (Prisma/TypeORM) fights this; a query builder gives exact control over SQL, `FOR UPDATE` and transactions |
| DB connection | `dateStrings: true`, `timezone: 'local'`, `decimalNumbers: true`; session `sql_mode` matches CI3 (no `ONLY_FULL_GROUP_BY`) | Same values in and out as PHP |
| Money | `decimal.js`, round to the company `precision` only at the edges | DB columns are `float`; never do arithmetic in JS floats |
| Validation | `zod` schemas in `libs/contracts` (also generate OpenAPI) | One source of truth for DTOs and docs |
| Auth | JWT (access 15 min, RS256) + rotating refresh tokens (30 days, stored hashed) | Stateless services; each one verifies the JWT with the public key |
| Config | `@nestjs/config` + zod-validated env, `.env.example` | Fail fast on bad config |
| Logging | `pino` (JSON) with request-id, user, company, outlet; secrets redacted | Can be traced across services |
| Errors | Sentry (backend + Flutter) | |
| Docs | OpenAPI 3 at `/docs` (dev/staging only) | Flutter generates its client models from it |
| Tests | Vitest/Jest unit tests, Testcontainers MySQL integration tests, **parity tests** (section 6) | |
| Quality | ESLint + Prettier, Husky + lint-staged, conventional commits | |
| Packages | pnpm workspaces | |
| CI/CD | GitHub Actions: lint → test → build images → push → deploy | |
| Runtime infra | Docker + docker-compose (Phase 1); Caddy or Nginx in front for TLS | |

---

## 3. Repo layouts

### 3.1 `vermont-resto-backend`
```
vermont-resto-backend/
├─ apps/
│  ├─ api-gateway/            src/{main.ts, app.module.ts, proxy/, health/}
│  ├─ auth-service/           src/{main.ts, auth/, devices/, me/}
│  ├─ org-service/            src/{outlets/, counters/, settings/}
│  ├─ register-service/       src/{register/}
│  ├─ catalog-service/        src/{menu/, tables/, customers/}
│  ├─ order-service/          src/{orders/, sales/, receipts/, sale-no/}
│  └─ monolith/               (optional: one process that imports every service module)
├─ libs/
│  ├─ db/          Kysely instance, generated types (Database), transaction helper, repositories
│  ├─ common/      envelope, AppError + codes, pino logger, config loader, pagination, health
│  ├─ auth/        JwtGuard, PermissionGuard (@RequirePerm('pos_1')), RequestContext (company/outlet/user/counter)
│  ├─ legacy/      CI3 compatibility: md5 verify, sale-no reservation, self_order_content mapper,
│  │               company-timezone clock, del_status/CSV helpers, outlet price resolver
│  ├─ pricing/     cart → totals engine (port of pos_script_v7.3.js), shared JSON test vectors
│  └─ contracts/   zod DTOs + OpenAPI generation
├─ db/
│  ├─ legacy-schema.sql       `mysqldump --no-data` of the live DB (reference only, never applied)
│  └─ migrations/             mob_*.sql, idempotent (CREATE TABLE IF NOT EXISTS ...), numbered
├─ test/
│  ├─ parity/                 CI3 vs Node row-diff fixtures (section 6)
│  └─ e2e/
├─ docker/                    Dockerfile (one multi-stage, APP arg), caddy/nginx config
├─ docker-compose.yml         mysql (dev seed from resto-demo-db dump), redis, all apps
├─ .github/workflows/
├─ nest-cli.json  pnpm-workspace.yaml  tsconfig.base.json  .env.example
└─ CLAUDE.md                  project rules (section 0) + commands
```

### 3.2 `vermont-resto-mobile`
Feature-first clean architecture (data / domain / presentation in each feature).
```
vermont-resto-mobile/
├─ lib/
│  ├─ main_dev.dart  main_staging.dart  main_prod.dart      (flavors → base URL, Sentry DSN, app name)
│  ├─ app/
│  │  ├─ app.dart              MaterialApp.router, theme, locale, RTL
│  │  ├─ router/               go_router routes + redirect guards (auth → outlet → register → pos)
│  │  ├─ theme/                design tokens, light/dark, tablet breakpoints
│  │  └─ di/                   Riverpod providers wiring (dio, storage, repositories)
│  ├─ core/
│  │  ├─ network/              Dio client, interceptors: auth header, refresh-on-401 (single-flight),
│  │  │                        Idempotency-Key, request-id, logging (dev only), error mapping
│  │  ├─ error/                Failure (sealed), AppException, error → user message (l10n)
│  │  ├─ storage/              flutter_secure_storage (tokens, device id), shared_preferences (UI prefs)
│  │  ├─ money/                Money formatter (company currency, position, precision, separators)
│  │  ├─ time/                 company timezone + date_format mapping (PHP format → intl)
│  │  ├─ pricing/              Dart port of the cart engine (instant UI totals; server stays authoritative)
│  │  └─ widgets/              shared buttons, dialogs, numpad, empty/error/loading states
│  ├─ features/
│  │  ├─ auth/                 data/{remote_ds, dto, repo_impl} domain/{entities, repo, usecases} presentation/{pages, controllers, widgets}
│  │  ├─ outlet/
│  │  ├─ register/
│  │  ├─ pos/                  tables/, menu/, cart/, checkout/
│  │  ├─ customers/
│  │  ├─ orders/               running orders, recent sales
│  │  ├─ receipt/
│  │  └─ settings/             profile, language, logout, about
│  └─ l10n/                    app_en.arb, app_ar.arb (RTL), app_fr.arb, app_es.arb
├─ test/                       unit tests (pricing vectors shared with backend), widget tests
├─ integration_test/           login → outlet → register → order → settle → receipt
├─ android/ ios/               flavors, signing via env, bundle ids
├─ analysis_options.yaml       very_good_analysis
└─ CLAUDE.md
```

### 3.3 Flutter tech stack
| Concern | Choice |
|---|---|
| Flutter / Dart | latest stable, null-safe, Material 3 |
| State + DI | **Riverpod** (`riverpod_generator`, AsyncNotifier) |
| Routing | `go_router` with redirect guards |
| HTTP | `dio` + interceptors; `retrofit` or generated client from OpenAPI |
| Models | `freezed` + `json_serializable` |
| Secure storage | `flutter_secure_storage` (Keychain / Keystore) |
| Local cache | `drift` (SQLite): menu bundle, customers and the cart draft, so the app survives restarts and slow networks |
| Money | `decimal` |
| i18n | `flutter_localizations` + ARB (en, ar with RTL, fr, es, the same languages as CI3) |
| Receipts | `pdf` + `printing` (view, share, print through the OS); ESC/POS Bluetooth/LAN thermal printing in phase 2 |
| Errors | `sentry_flutter` |
| Lints / tests | `very_good_analysis`, `mocktail`, `integration_test` |
| Builds | flavors dev/staging/prod; fastlane or Codemagic for store builds |

**Online-first in v1:** an invoice number must be reserved on the server, and CI3's rule is "never create a number offline". So placing and settling an order needs the network. The cart draft is saved locally, so a network drop never loses work. Full offline mode is out of scope (D5).

---

## 4. API contract v1 (`/api/v1`)

**Conventions**
- Success: `{ "data": ..., "meta": {...} }`. Error: `{ "error": { "code": "REGISTER_NOT_OPEN", "message": "...", "details": {...} } }`.
- HTTP codes: 400 validation, 401 auth, 403 permission or scope, 404, 409 conflict/version, 422 business rule, 429 rate limit.
- Write endpoints that create money records require an `Idempotency-Key` header (UUID). The result is stored in `mob_idempotency_keys`, so a retry returns the same response.
- Lists use cursor or page pagination. Large reference data (menu, settings) supports `ETag` / `If-None-Match`.
- Money goes over the wire as **strings** (`"12.50"`), dates as ISO strings in the company timezone with an offset.

| # | Method & path | Service | Permission / precondition | CI3 equivalent |
|---|---|---|---|---|
| A1 | `POST /auth/login` `{username, password, deviceId}` | auth | user and company checks (1.1) | `Authentication::loginCheck` |
| A2 | `POST /auth/login-pin` `{pin, deviceId}` | auth | device must be paired with the company (5.3) | PIN branch |
| A3 | `POST /auth/refresh` `{refreshToken}` | auth | rotate; reuse of a token revokes the whole family | — |
| A4 | `POST /auth/logout` | auth | revoke refresh token | `logOut` |
| A5 | `GET /me` | auth | user, permissions list, company settings for the POS | session keys |
| A6 | `POST /devices/pair` `{deviceId, name}` | auth | Admin, or user with password login | new |
| O1 | `GET /outlets` | org | outlets the user is assigned to | `getAllOutlestByAssign` |
| O2 | `POST /outlets/{id}/select` | org | outlet in the user's list and company; returns a new access token with an `outlet_id` claim + outlet info | `setOutletSession` (+ the missing check) |
| O3 | `GET /outlets/current/counters` | org | outlet selected | `openRegister` view |
| O4 | `GET /pos/settings` | org | outlet selected; currency, tax, charges, rounding, defaults, payment methods, order types, delivery partners, waiters | `POS()` data load |
| R1 | `GET /register/current` | register | outlet selected; open register for the counter (or none) | `isOpenRegister` |
| R2 | `POST /register/open` `{counterId, opening:[{paymentId, amount}]}` | register | joins the register if one is already open on that counter | `Register::addBalance` |
| R3 | `GET /register/current/summary` | register | preview per payment method | `registerDetailCalculationToShow` |
| R4 | `POST /register/close` | register | `pos_21`; no unsettled orders | `Sale::closeRegister` |
| C1 | `GET /catalog/menu` | catalog | outlet selected; categories, items (outlet price per order type), variations, modifiers, taxes, kitchen, active promotions; ETag | `getAllFoodMenus` etc. |
| C2 | `GET /catalog/tables` | catalog | areas + tables + occupancy (running sale_no, total, age) | table grid landing |
| C3 | `GET /customers?q=` / `POST /customers` / `GET /customers/{id}` | catalog | due + loyalty balance computed like CI3 | customer modal |
| P1 | `POST /orders/quote` `{cart}` | order | no writes; authoritative totals (pricing engine) | browser maths |
| P2 | `POST /orders` `{cart, orderType, tables, customerId, waiterId}` + Idempotency-Key | order | `pos_1`, register open (except waiters); reserves `sale_no`, writes the running/kitchen copy | `reserve_sale_numbers` + `save_running_order` + `put_table_content` + `add_kitchen_sale_by_ajax` |
| P3 | `GET /orders/running` | order | outlet scope; supports `?since=version` for polling | `get_running_orders` |
| P4 | `GET /orders/{saleNo}` | order | | |
| P5 | `PUT /orders/{saleNo}` `{cart, version}` | order | 409 on a version mismatch; quantity reduction needs `canVoidOrderedItem` (Admin/Manager) | re-order / KOT delta |
| P6 | `POST /orders/{saleNo}/cancel` `{reason}` | order | permission; writes the audit log | `add_cancel_audit_report` + `remove_running_order` |
| P7 | `POST /orders/{saleNo}/settle` `{payments[], discount?, staffMeal?, emailTo?}` + Idempotency-Key | order | register open; payments validated like `validEditedPayments` | `push_online` |
| P8 | `POST /sales` `{cart, payments...}` + Idempotency-Key | order | quick take-away: create + settle in one transaction | place + pay |
| S1 | `GET /sales/recent?page=` | order | outlet + counter scope | `get_recent_sales` |
| S2 | `GET /sales/{id}` / `GET /sales/{id}/receipt` | order | receipt view model (everything `print_invoice.php` uses) | `print_invoice` |
| S3 | `POST /sales/{id}/email` `{to}` | order | inserts into `tbl_email_queue` (the CI3 cron sends it) | `queueBillEmail` |
| H1 | `GET /health`, `/ready` | all | | |

Out of v1 (phase 2+): split bill, refund, edit a settled sale, hold/draft on the server, kitchen display, waiter-to-cashier handoff flags, multi-currency cash, self/online order acceptance, thermal printing.

---

## 5. Data changes (additive only)

### 5.1 New tables: `db/migrations/001_mobile_api.sql`
Also copied to `vermont-restro-2/Update/mobile_api_migration.sql`, so the live DB can be updated with the PHP-runner method.
```sql
CREATE TABLE IF NOT EXISTS mob_devices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT NOT NULL, device_id VARCHAR(64) NOT NULL, name VARCHAR(100),
  platform ENUM('android','ios') NOT NULL, status ENUM('active','revoked') DEFAULT 'active',
  paired_by INT NOT NULL, last_seen_at DATETIME NULL, created_at DATETIME NOT NULL,
  UNIQUE KEY uq_company_device (company_id, device_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mob_refresh_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL, company_id INT NOT NULL, device_id VARCHAR(64) NOT NULL,
  family_id CHAR(36) NOT NULL, token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL, revoked_at DATETIME NULL, created_at DATETIME NOT NULL,
  UNIQUE KEY uq_hash (token_hash), KEY ix_user (user_id), KEY ix_family (family_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mob_login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(100) NOT NULL, device_id VARCHAR(64), ip VARCHAR(45),
  success TINYINT(1) NOT NULL, created_at DATETIME NOT NULL,
  KEY ix_ident_time (identifier, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mob_idempotency_keys (
  idem_key CHAR(36) NOT NULL, user_id INT NOT NULL, endpoint VARCHAR(100) NOT NULL,
  request_hash CHAR(64) NOT NULL, status ENUM('processing','done') NOT NULL,
  response_code SMALLINT NULL, response_body MEDIUMTEXT NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY (idem_key, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 5.2 Indexes (checked on the live DB before they are added)
- Non-unique indexes are always safe: `tbl_sales(sale_no, company_id)`, `tbl_kitchen_sales(sale_no, company_id)`, `tbl_sale_payments(counter_id, outlet_id, date_time)`.
- A **UNIQUE** key on `tbl_sales(sale_no, company_id)` would stop the CI3 double-insert race as well. First look for existing duplicates. → Decision D6.

### 5.3 Security rules specific to mobile
- **PIN login** only from a device in `mob_devices` (status active) for that company. Pairing needs a password login by an Admin, or by a user with the pairing permission.
- PIN lookup: `login_pin = ? AND company_id = <device company>`.
- **Lockout:** 5 failed attempts in 15 minutes per identifier+device → 15 minute lock. Applies to password and PIN (`mob_login_attempts`).
- **JWT claims:** `sub`, `cid` (company), `oid` (outlet, after select), `role`, `perms` (hash or version), `did` (device).
- **Permission cache:** `/me` returns the permissions. Services check the claims and re-read `tbl_role_access` on refresh, so a role change applies within 15 minutes.
- **Responses never contain** password hashes, PINs, SMTP or payment-gateway secrets, or `white_label` data.
- **Transport:** TLS only; HSTS on the gateway. Optional certificate pinning in the app (phase 7).

---

## 6. Parity: the part that decides whether this works

Mobile sales must look exactly like CI3 sales. How that is guaranteed:

1. **Fixture capture (Phase 0).** On a copy of `resto-demo-db`, run the CI3 web POS through about 15 scenarios and dump every row each one writes:
   - dine-in with a table, take-away, delivery with a partner
   - item discount, cart % discount, service charge %, tips, rounding on/off
   - exclusive and inclusive tax, GST (CGST/SGST vs IGST)
   - modifiers, variations, combo, complementary item, promo free item
   - split payment (cash + card), loyalty points, walk-in vs named customer with a due
   - staff meal
2. **Replay in Node.** The same cart goes through Node; diff the rows table by table.
   - Allowed differences: ids, `random_code`, timestamps.
   - Everything else must match, **including the `self_order_content` JSON** (key order does not matter).
3. **Cross-check in CI3.** Each mobile-made sale must open in the CI3 Recent Sales list and in edit, reprint, refund, the register close report, the Z report and the stock reports.
4. **Pricing vectors.** `libs/pricing/test-vectors/*.json` is shared with the Dart pricing port, so web, Node and Flutter get the same totals for the same cart.
5. **Shared running orders.** An order placed on mobile shows up on a CI3 terminal's running list within one poll, and the other way round. Both sides follow the `version` rule from `docs/shared_running_orders.md`.

Any change to `pos_script_v7.3.js` pricing or to `push_online` needs a matching change in `libs/pricing` / `libs/legacy` (noted in both repos' CLAUDE.md).

---

## 7. Mobile screens

Phone layout first; the tablet layout (two panes: menu + cart) comes in phase 6. Routes are `go_router` paths.

| # | Screen | Route | Main content / actions | APIs | Gate |
|---|---|---|---|---|---|
| 1 | Splash | `/` | restore session from secure storage, refresh token, decide the next route | A3, A5 | — |
| 2 | Login | `/login` | tabs **Username + Password** / **PIN** (PIN tab only on a paired device); errors: inactive, blocked, subscription expired, locked out | A1, A2 | — |
| 3 | Device pairing | `/pair` | shown after password login on an unpaired device for an Admin; device name | A6 | Admin |
| 4 | Outlet selection | `/outlets` | outlet cards (name, code, address); skipped automatically if there is one outlet | O1, O2 | logged in |
| 5 | Counter + open register | `/register/open` | counter picker; one amount field per payment method; total; joins an already-open register | O3, R1, R2 | outlet selected |
| 6 | POS home (table grid) | `/pos` | areas as tabs, table tiles (free / running + total + age); order-type switch (Dine-in, Take-away, Delivery); FAB "New order"; pull to refresh + 5–7 s polling | C2, P3 | register open or waiter; `pos_1` |
| 7 | Menu | `/pos/order/:draftId/menu` | category chips, search, item grid with outlet price per order type, veg/bar badges, promo badge | C1 (cached) | — |
| 8 | Item sheet | bottom sheet | variation picker, modifiers (multi), qty, note, item discount (if `pos_4`), complementary toggle (if allowed) | — | — |
| 9 | Cart | `/pos/order/:draftId/cart` | lines with modifiers, qty stepper (a reduction on a sent order asks for a void reason, Admin/Manager only), customer chip, waiter, table + persons, cart discount, charge, tips; live totals; **Place order / Update order** | P1, P2, P5 | — |
| 10 | Customer picker | `/customers/pick` | search by name or phone, recent, add new (name, phone, email, address, GST); shows due and loyalty points | C3 | — |
| 11 | Running orders | `/orders/running` | list/filter by type and table; open → cart; cancel with reason | P3, P4, P6 | — |
| 12 | Checkout / payment | `/pos/order/:saleNo/pay` | final totals, split tenders across payment methods (cash numpad + given/change), loyalty redeem, staff meal (if allowed), email bill toggle; **Settle** | P1, P7, P8 | register open |
| 13 | Receipt | `/sales/:id/receipt` | receipt laid out like the 80 mm invoice (business, outlet, tax no, lines, taxes, payments, QR of the public invoice link); share PDF, print through the OS, email | S2, S3 | — |
| 14 | Recent sales | `/sales` | today's sales on this counter, search by sale_no or customer, open receipt | S1 | — |
| 15 | Register summary + close | `/register` | per payment-method breakdown (opening, sales, refunds, expense...), closing total; **Close register** with confirm; blocked while orders are unsettled | R3, R4 | `pos_21` |
| 16 | Settings / profile | `/settings` | user, outlet, counter, switch outlet, language (en/ar/fr/es), app version, **Logout** | A4 | — |
| 17 | System states | — | no internet banner, session expired → login, permission denied, register closed by someone else, update required | — | — |

**Logout (module 5):** revoke the refresh token on the server (A4), wipe the tokens and the outlet context from secure storage, clear the cached cart drafts for this user, reset the providers, then `go('/login')`.

---

## 8. Phases (mapped to the 8 phases in the proposal)

Each phase lists what it delivers and when it counts as done.

### Phase 0: Decisions and groundwork (before any code)
- Close decisions D1–D7 (section 10).
- `mysqldump --no-data` of the live `restodb` → `db/legacy-schema.sql`. Run a diff against `resto-demo-db`.
- Capture the parity fixtures (section 6.1) on a local copy.
- Create both repos with the layouts from section 3, plus a CLAUDE.md in each.
- **Done when:** hosting is decided, the schema dump is committed, at least 15 fixtures are captured.

### Phase 1: Backend setup
- NestJS monorepo: gateway + 5 service skeletons and all `libs/` stubs.
- docker-compose with MySQL (seeded from the demo dump) and Redis.
- Health checks, pino logging, error envelope, zod config, OpenAPI.
- CI pipeline (lint, test, build).
- **Done when:** `docker compose up` starts every service, `/api/v1/health` works through the gateway, CI is green.

### Phase 2: Database connection and core libraries
- `libs/db` (Kysely + codegen types, transaction helper with `FOR UPDATE`), with time and connection settings matching PHP.
- `libs/legacy`: md5, sale-no reservation, timezone clock, CSV/JSON column helpers, outlet price resolver.
- `libs/pricing` port + test vectors from the fixtures.
- `mob_*` migration (5.1).
- **Done when:** pricing vectors pass, and sale-no reservation under 50 concurrent calls gives no duplicates.

### Phase 3: Auth and outlet APIs
- A1–A6, O1–O4, JWT + refresh rotation, lockout, device pairing, permission guard.
- **Done when:** these all pass e2e: login (password and PIN), blocked company, expired subscription, inactive user, `will_login=No`, wrong outlet → 403, refresh-token reuse → family revoked.

### Phase 4: Register and POS APIs
- R1–R4, C1–C3, P1–P8, S1–S3.
- Idempotency on every money write; a `FOR UPDATE` lock on `sale_no` during settle.
- **Done when:** every parity fixture matches (section 6.2), the CI3 cross-check (6.3) passes, register close totals match CI3 to the cent, and a retried settle with the same key does not create a second sale.

### Phase 5: Flutter setup and UI
- Project with flavors, theme, router guards, l10n (en, then ar/fr/es), Dio stack, secure storage, drift cache.
- All screens from section 7 built against mocked repositories.
- **Done when:** the whole flow can be clicked through on mocks on Android and iOS, phone + tablet; RTL works in Arabic.

### Phase 6: API integration
- Real repositories, refresh-on-401, polling for tables/running orders, cart draft persistence, Dart pricing parity with the vectors, receipt PDF.
- **Done when:** the integration test (login → outlet → open register → dine-in order → update → settle split cash/card → receipt → close register) passes against staging, and the same sale looks right in CI3.

### Phase 7: Testing, hardening, performance
- Load test (k6) of quote, place and settle at the expected peak.
- Security review: OWASP API Top 10, rate limits, token storage, logs free of PII.
- Sentry on both sides. Slow-query review with the added indexes.
- Pilot at one outlet with CI3 running in parallel.
- **Done when:** p95 under 300 ms for the menu and quote endpoints and under 800 ms for settle, no P1 bugs open after a 1-week pilot.

### Phase 8: Deployment
- Backend: production server (D1), TLS, backups, monitoring, zero-downtime deploys.
- Run `Update/mobile_api_migration.sql` on live with the PHP runner (see the live-deploy notes).
- Android: Play Console internal → closed → production. iOS: TestFlight → App Store review (privacy labels, login demo account for the reviewer).
- **Done when:** the apps are live in both stores, a runbook is written, a rollback path is tested.

### Later (phase 2 of the product)
Split bill, refunds, editing a settled sale, Bluetooth/LAN thermal printing (KOT + invoice), kitchen display + `realtime-service`, waiter mode (no register, handoff to cashier), multi-currency cash, holds, self/online order acceptance, push notifications (FCM), offline mode with deferred settle.

---

## 9. Risks

| Risk | Impact | Mitigation |
|---|---|---|
| GoDaddy refuses remote MySQL (error 1130) | Node cannot reach the DB | D1: whitelist the server IP in cPanel "Remote MySQL", or move DB + CI3 to the same VPS |
| `self_order_content` shape drifts from CI3 | Mobile sales break edit/reprint on the web | Parity fixtures in CI; one mapper in `libs/legacy` |
| Pricing differs by 0.01 | Register and report mismatches | Decimal maths, shared vectors, the server is authoritative |
| CI3 updates (vendor patches) change tables or JS | Silent parity breakage | Schema-diff check in CI against `legacy-schema.sql`; re-run fixtures after each CI3 change |
| Double insert from CI3's own race | Duplicate sales | Node locks + idempotency; D6 unique key |
| 4-digit global PIN | Account takeover | Device pairing + company scope + lockout |
| Timezone mismatch (first company's zone) | Sales land on the wrong day or register window | Use the same rule as CI3; parity test near midnight |
| Shared DB load from extra services | Slow web POS | Small pools per service (5–10), menu cache with ETag/Redis, indexes in 5.2 |

---

## 10. Open decisions (for the owner)

| # | Decision | Recommendation |
|---|---|---|
| D1 | **Where does Node run, and how does it reach MySQL?** (a) VPS + cPanel Remote MySQL whitelist; (b) move CI3 + MySQL + Node to one VPS; (c) cPanel "Setup Node.js App", if GoDaddy offers it, monolith only | **(b)** long term (lowest latency, full control). **(a)** is acceptable for a pilot if GoDaddy allows a remote IP whitelist |
| D2 | State management: Riverpod or Bloc | **Riverpod** (less boilerplate, testable, works well with codegen) |
| D3 | v1 scope: dine-in with tables + take-away + delivery, or take-away only first? | All three order types, with split bill and refund deferred |
| D4 | Settlement modes: `pre_or_post_payment` 1 (pay after eating) only, or 2 as well? | v1 supports **1** plus direct take-away settle; mode 2 in phase 2 |
| D5 | Offline mode | Not in v1 (server-reserved invoice numbers); local cart drafts only |
| D6 | Add a UNIQUE key on `tbl_sales(sale_no, company_id)` | Yes, if the live data has no duplicates (check first); it also fixes the CI3 race |
| D7 | App identity: app name, bundle id (e.g. `com.vermonttechnology.resto`), store accounts, icon and brand colours | Owner to provide |

---

## 11. Next steps
1. The owner answers D1–D7.
2. Create the empty folders `vermont-resto-backend` and `vermont-resto-mobile` and add both to this VS Code workspace.
3. Start Phase 0 (schema dump + fixtures), then Phase 1 scaffolding in both repos.
