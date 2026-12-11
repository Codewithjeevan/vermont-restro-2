# 05 · App shell: sidebar with user, outlet, counter

**Goal:** stop packing everything on the home screen and the bottom bar. A proper sidebar shows who is signed in and where they are working.

## Where it stands
- There is a bottom navigation with 5 tabs (Tables, Orders, Sales, Register, Settings), and a rail at ≥ 840 px.
- The user and the outlet are shown only in Settings.

## Design
- **Phone:** a `Drawer` (hamburger in the app bar, swipe from the edge). **Tablet (≥ 840 px):** a permanent sidebar, collapsible to icons.
- **Header card** (top of the sidebar):
  - avatar initial, full name, designation, role badge (Admin / Cashier / Waiter)
  - **outlet name + code**, with a "Switch" action when the user has more than one outlet
  - **counter**, with a register status dot: open (opened by / at) or closed → "Open register"
  - a connection status dot (API reachable, realtime connected from 01)
- **Sections:**

  | Section | Items |
  |---|---|
  | POS | New order, Tables, Running orders (badge count) |
  | Sales | Recent sales, Customers |
  | Register | Summary, Close register (`pos_21`) |
  | Kitchen | Print KOT settings; Kitchen display later (09) |
  | Settings | Language, Printer / KOT, Device (pairing), About |
  | Footer | Log out, app version, environment (dev / staging) |
- **Permissions:** items the user's permissions do not allow are hidden (`pos_*` from `/me`).
- **Home screen:** it becomes the table grid / order-type launcher only. The bottom bar is removed on phones, or reduced to the 3 most used destinations (Tables, Orders, New order). The owner chooses on review.
- **Routing:** keep go_router with `ShellRoute`; the sidebar is the shell. Deep links stay the same.

## Tests
- Widget tests:
  - the header shows the user, outlet and counter from the session
  - permission-hidden items do not render
  - switching outlet clears the counter and routes to the register page
- Golden tests for phone and tablet layouts (en + ar RTL).

## Done when
The sidebar is on every main screen with the user, outlet and counter details. The home screen shows only the POS launcher. Phone, tablet and RTL layouts are checked on the emulator.

## Status: done (2026-12-11)

**Built**
- **Layout:**
  - Phones: a drawer; the bottom bar is removed.
  - Tablets: a permanent sidebar, collapsible to a rail and remembered.
- **Header:** user, role badge, outlet + code (Switch when the user has several), counter + register status and who opened it, live dot.
- **Sections:** POS, Sales, Register, Kitchen, Settings, Log out and version. Items are hidden by permission.
- **RTL:** supported.
- **Tests:** 12 widget tests.

**Verified:** on the emulator, the drawer shows CASHIER / Cashier, the outlet "CALIFORNIA BURGER - L.L.C 000001", and "Counter 1 · Opened by Admin User at 10:39".

**Left**
- Golden tests.
- The app version is a constant kept in step with `pubspec.yaml`.
