# Offline mode

CareBridge is an academic prototype for fictional data, not a production or
clinical system. Offline support is intentionally limited; it does not make
the application or its data safe for use on an unmanaged device.

## What works offline

- After visiting the app online once, the service worker can return a static
  offline page when an authenticated page cannot be reached. It never caches
  department pages, patient data, or API responses.
- An already-open authenticated Reception page can queue patient-registration
  drafts. An already-open authenticated Nursing page can queue a submitted
  nursing assessment (complaint, symptoms, observations, and measurements).
- The queue shows each draft's state. It replays sequentially after the server
  is available, uses a UUID idempotency key, and retains synced results until
  the user removes them or signs out. A failed item can be retried or discarded.
- The role list may be used from previously cached reference data for
  read-only display. There is no separate fee-catalogue endpoint to cache.

Keep the Reception or Nursing page open while disconnected. Reloading a
department page shows only the offline shell; patient pages are not cached.
Other actions, including visits, login/logout, billing/payments, dispensing,
stock changes, prescriptions, referrals, testing, and therapy, require a
connection and are not queued. MySQL/API errors are shown as connection
failures rather than being treated as successful saves.

## Setup and limits

Import `database/migrations/20261110_offline_idempotency.sql` once in
phpMyAdmin before using offline replay. The API uses the migration table in the
same transaction as the patient or nursing record; do not edit `database/hosp.sql`
for this feature.

IndexedDB stores queued registration and assessment data on the browser device
without encryption. A sign-out confirmation warns that pending drafts will be
cleared; successful logout clears the queue and cached lookups. Do not use
real patient data. This is not a production offline workflow.

Service workers are supported on `localhost` or HTTPS. A plain-HTTP LAN IP
address will not register the service worker. Visit the app while online first
so the shell and static assets are available for the offline fallback.

## Manual test

Manual status: manual test run locally: not yet run. The automated checks below
have been run, but the browser-only sequence requires the presentation user to
operate XAMPP and the staff UI.

1. Import the idempotency migration, start Apache and MySQL, sign in as a
   receptionist, and open
   `http://localhost/hospital-system/frontend/reception/index.php`.
2. Reload the page once while online so the service worker installs and takes
   control. Keep this Reception tab open.
3. Stop Apache in XAMPP. Submit a fictional patient registration from the
   already-open page. It should report that the draft was saved on this device,
   and the shared banner should show one pending item. In another tab, reload a
   department URL; it should show only the offline fallback page.
4. Restart Apache and MySQL. The app probes the server while drafts are pending
   and replays when it is available. The queue item should show “Synced
   successfully” and pending count should return to zero.
5. Search for the generated patient online. Exactly one record should exist.
   The queue retains the synced result until removed or logout.
6. To test Nursing, open an eligible visit and keep its assessment page open
   before stopping Apache. Submit an assessment while disconnected, restore
   the server, and confirm the queue syncs once. No nursing decisions or other
   clinical actions are queued.
7. Stop MySQL while Apache remains running, submit another eligible Reception
   registration, and verify it is not reported as saved. The banner should show
   the hospital server unavailable state and provide Reload page. It must remain
   in the queue only if the browser could not reach the server, not when MySQL
   is reachable but the API returns a 503.
8. Restore MySQL and sign in again if the 30-minute session expired or the page
   was redirected to login. Replay must remain paused until the same staff user
   signs in. It must not replay queued data as another account.
9. Open the queue after one successful replay and verify the item is marked
   Synced successfully. Reload once and verify the server does not create a
   duplicate record.
10. Confirm sign out is explicit and warned. When unsynced drafts exist, sign
    out must ask for confirmation and explain that drafts will be cleared. After
    confirming, the queue and lookup caches must be empty.

## Verification scope

- Queue allow-list: `/api/reception/patients` and
  `/api/nursing/visits/{id}/assessment` only.
- Not queued: login, logout, payments, dispensing, stock, prescriptions,
  referrals, testing, therapy, visits, and all other POST actions.
- Replay: the same UUID and endpoint sent twice must return or create one
  resource. `20261110_offline_idempotency.sql` creates `api_idempotency` and
  should be the final migration in a fresh-database sequence.
- Session: session expiry pauses replay and requires the same staff account to
  sign in before the IndexedDB owner check permits replay.
