# 13 · Hosting, go-live, app stores

**Blocked on owner decisions:**
- **D1: hosting.** GoDaddy refuses remote MySQL (error 1130) and can't run Node.
- **D7: app identity.** Name, bundle id, icons, store accounts.

## Steps
1. **Hosting (D1).** Recommended: one VPS with CI3 + MySQL + the API (docker-compose), or a VPS + GoDaddy "Remote MySQL" whitelist for a pilot.
   - TLS via Caddy.
   - Daily DB backups.
2. **Live migration.** Run `Update/mobile_api_migration.sql` on `restodb` and `resto-demo-db` with the PHP-runner method (live-deploy notes). Back up first; check mode first.
3. **Deploy.**
   - GitHub Actions builds the images and deploys to the VPS.
   - Staging (resto-demo) first, then prod (resto).
4. **Pilot.** One outlet with web and mobile running side by side for a week. Run the sync report and the audit script every day.
5. **App stores.**
   - Android: Play Console internal → closed → production.
   - iOS: needs a Mac with Xcode (not on the current machine), TestFlight, then App Store review with a demo login.
6. **Runbook.** Restart, rotate keys, restore a backup, roll back a release, and what to do when the print server or printers are down.

## Done when
The apps are live in both stores against the production API, the pilot week is closed with no P1 bugs, and the runbook is written.
