# 12 · Security, monitoring, hardening

## Security
- **Cleartext HTTP:** it is allowed in every Android build today (needed for LAN print servers).
  - Restrict the API to HTTPS in prod builds: the app refuses an `http://` API URL outside dev.
  - Keep cleartext only for print servers and printers on private ranges (enforced in the transport code).
- **Login protection:**
  - PIN login: keep device pairing + lockout. Add an admin screen to list and revoke devices.
  - Rate limits: per user as well as per IP. Captcha-free lockout on the web side is out of scope.
- **Secrets:**
  - JWT keys from a secret store; rotate with `kid`.
  - `.env` is never committed (already).
  - The DB user per service gets least-privilege GRANTs (plan section 2.1).
- **API checks:**
  - Dependency audit in CI: `pnpm audit`, `flutter pub outdated`.
  - OWASP API Top 10 review. Any endpoint that takes an id must check company, outlet and permission.
- **App data:** tokens are in secure storage (done). Add an optional app lock (PIN / biometric) for shared tablets.

## Monitoring
- **Sentry:** on backend and mobile, with release and environment tags, and no PII (strip names and phones).
- **Logs and health:**
  - Structured logs with request-id, shipped to the chosen host (task 13).
  - `/health/ready` checked by uptime monitoring.
- **Business alerts:** daily sync report (task 01) and audit script (task 02). Alert when non-zero.

## Done when
A prod build cannot talk to an HTTP API, Sentry receives errors from both sides, and the security review checklist is signed off.

## Status: done (2026-12-11)

The security review checklist is in `vermont-resto-backend/docs/SECURITY.md` section 9. It is signed off at go-live (task 13), against the real server.

**Backend**
- **Devices:** `GET /devices`, `POST /devices/{id}/revoke`, `POST /devices/{id}/restore`.
  - Revoking ends the device's sessions and its PIN sign-in.
  - An admin cannot revoke the device they are using.
  - Last seen is updated on sign-in, every token refresh and pairing, and is shown in company time.
- **Rate limits:**
  - sign-in: 20 per minute per IP (`RATE_LIMIT_LOGIN_PER_MINUTE`)
  - per user and device: 300 per minute
  - per IP overall: 3000 per minute
- **Request id:** every response carries `x-request-id`.
- **JWT key rotation:** done with `kid` and several public keys, with no downtime. The procedure is in SECURITY.md.
- **Least-privilege MySQL users:** one per service (`db/grants.sql`, `pnpm db:grants`). Each can write only its own tables. The DB connection uses TLS (`DB_SSL`).
- **Sentry:** optional, set by `SENTRY_DSN`. It reports 5xx errors with personal data removed (names, phones, emails, tokens, bodies, query strings). This was proven against a local fake Sentry.
- **Daily data check:** `pnpm audit:data` now has 17 checks, including live web↔mobile sync. A daily cron recipe is in SECURITY.md.
  - Renamed from `pnpm audit`, which is pnpm's own dependency audit.
- **CI:** `pnpm audit --prod --audit-level=high`. Runtime dependencies are clean. Dev tools have 5 moderate findings.
- **Tests:** `pnpm test:security` runs 8 OWASP API Top 10 checks:
  - company 17's admin probes company 1's data and gets 404 / 403
  - forged, tampered, `alg=none` and expired tokens are refused
  - a cashier is refused admin endpoints
  - mass assignment, injection and data exposure
  - the revoke flow
  - DB grants

**Mobile**
- A staging/prod build with an `http://` API stops at start-up with a clear screen.
- Cleartext HTTP and raw TCP go only to LAN / private addresses (KOT print server, printers). Anything else is refused before sending.
- **Devices screen** (admins only, in Settings and the sidebar): list, revoke with confirmation, restore, and a "This device" tag.
- **Sentry:** optional, set by `--dart-define=SENTRY_DSN`. It has a PII scrubber, and the API request id is attached to errors. A 5xx error shows "Ref: <id>".
- **App lock:** optional, with fingerprint, face or device PIN, after 1 / 2 / 5 / 15 minutes in the background and on a cold start. An opaque cover hides the app.
- **Tests:** 196 Flutter tests.

**Verified on the emulator (2026-12-11)**
- The cashier has no Devices item; the admin does.
- The list comes from the real API, with Dubai times.
- Revoke works from the app.
- App lock: turned on with the device PIN. On a cold start the app is locked behind the cover; it unlocks with the PIN and opens where it was.

**Left**
- **At go-live (task 13):**
  - set `SENTRY_DSN` on both sides
  - narrow the `'%'` host in `grants.sql`
  - `DB_SSL=verify` with the CA
  - keys in the secret store
  - the daily `audit:data` cron
  - sign off the SECURITY.md checklist
- App lock and Face ID are not tested on a real device; there is no iOS build (no Xcode).
- On the emulator, a light grey dim from the system unlock prompt stayed until the app went to the background once. Check this on a real device.
- New strings are in English in ar / fr / es.
