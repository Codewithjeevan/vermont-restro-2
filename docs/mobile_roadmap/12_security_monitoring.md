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
