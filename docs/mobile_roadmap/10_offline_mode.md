# 10 · Offline mode

**Goal:** keep taking orders when the internet drops, without breaking invoice numbering.

## Constraint
The web rule is "never create a number offline" (`docs/sale_no_format_feature.md`).

## Options (owner decision)
| Option | How it works | Trade-off |
|---|---|---|
| **A. Number reservation** | Each device reserves a small block of numbers while online (e.g. 5) and uses them offline | Gaps and out-of-order numbers; needs CI3 to accept them; `bumpCompanySaleCounter` already protects the counter |
| **B. Offline drafts** | Offline orders get a temporary local id and a "pending" badge; the real `INV` number is assigned when they sync | Kitchen tickets print with a temporary number |
| **C. Keep online-only** | Show a clear offline banner and block Place / Pay | No risk, but the device is unusable offline |

Recommended: **B**, with KOT printing allowed offline (the kitchen needs the food) and the bill only after sync.

## Work (if B)
- **Local queue:** a drift store of orders and actions.
- **Sync engine:**
  - idempotency keys are already server-side
  - ordered replay
  - conflict screen when the server refuses (item removed, price changed)
- **Menu, customers, settings:** cached for offline (ties to 04).

## Done when
Airplane mode → take 3 orders → KOT prints → back online → orders get `INV` numbers in order, with no duplicates, visible on the web.
