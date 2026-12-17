# Next

## Done (2026-12-14)

Upgrade to the current stack, branch `upgrade/laravel-13-statamic-6`:

- Laravel 10 → 13, Statamic 5 → 6, PHP ≥ 8.3 (Composer platform pinned to 8.4.0)
- Slim Laravel structure (`bootstrap/app.php`, no kernels), config taken from
  alphacare.ch's upgrade (flat-file defaults: file cache and sessions, sync
  queue), locale `de`. Statamic 6's `please`.
- Removed what was unused: Sanctum, Bard Texstyle, the Corcel config and the
  empty api/channel routes.
- `{{ nav:main }}` → `{{ nav handle="main" }}`, search index on `content`
  instead of the removed `all`, parent field removed from the page blueprint
  (`updates:run`).
- Front end: Vite 7 + Tailwind 4 (theme in `resources/css/app.css`,
  utilities imported unlayered so the site CSS behaves as with Tailwind 3).
  Only Alpine is left as a dependency; Vue, axios, Fancybox and the
  Tailwind plugins were never used. Computed styles and boxes of every
  element on 4 pages × 5 widths (375–1440) × 5 states (alert, closed,
  scrolled, menu open, hover) against the old build: 0 box differences;
  only invisible ones left (`translate`/`scale` instead of `transform`,
  `space-*` margin on the other side, oklab colours, full radius value).
  Hover now only applies on devices that can hover (Tailwind 4 default).
- Work Sans self-hosted (`resources/fonts`, Google's v24 files), no more
  requests to Google; screenshots pixel-identical.
- Open (content, for the client): the privacy policy still describes Google
  Analytics and Privacy Shield, but the site loads no analytics.
- Verified: rendered HTML of `/`, `/impressum`, `/datenschutz` and a 404
  identical to before, apart from the CSRF token and `as="script"` on the
  module preload. Smoke test (`php artisan test`): every published entry
  renders, the main CP screens load.

## Done (2026-12-14): sign-up form

- Statamic set «Anmeldeformular» (`application_form`): a Vue 3 island
  (`resources/js/form`), copied from aporta-stiftung.ch without the password
  gate and the renewal mode. Preferences are the estate's rooms, floors and
  exteriors; all choices and the rent limits come from liegenschaften's
  `/api/v1/lookups?estate=kornhaus-roetelstrasse`.
- `POST /api/form/register` (10/min per IP) validates as strictly as
  liegenschaften does (choices checked against the same lookups, 503 while
  they cannot be loaded), keeps the sign-up in
  `storage/app/private/json/pending`, and queues `ForwardApplication`
  (15 tries over ~1.5 days; a refusal is not retried and mails
  `APPLICATION_FAILURE_ALERT_EMAIL`).
- Open/closed: `APPLICATION_FORM_OPEN`. Closed, the block shows its
  «Text bei geschlossener Anmeldung» and the endpoint answers 403.
- Queue on sqlite (`database/database.sqlite`), worked by the scheduler
  every minute (`queue:work --stop-when-empty`).
- Locally an unpublished page `/anmeldung` holds the block (content is not
  in git: create the page in the CP on production).
- Verified: 14 tests; locally in the browser, form → queue → liegenschaften,
  stored with the right estate, rooms, floors and E.164 phones.

## Done (2026-12-17)

- Prod content and `public/assets` checked against Statamic 6:
  `updates:run 5.73.5` changes nothing in `content/`, the three pages render
  to the same HTML as the live site (apart from the Tailwind 4 class
  renames), every image and video URL answers 200.
- Architecture image: the preset was passed with literal quotes
  (`'focal-4-3'`), so every breakpoint got the uncropped original. Now the
  4:3 focal crop, like the intro.
- 404 page in the site layout (`errors/layout.antlers.html` wraps
  `layout/default`, body class `page-error`). Before it was a bare `<p>`.

## Done (2026-12-17): area and rent per apartment row

- «Wohnungen» rows have two new optional text fields, «Fläche» (`area`) and
  «Nettomietzins» (`rent`), each on its own row in the CP. The area is entered
  without unit («ca. 60»); the template adds «m<sup>2</sup>». The rent is
  entered without «CHF»; the line «Nettomietzinse in CHF» appears below the table
  once a row has a rent.
- «Typ» is a plain text field now instead of Bard, and all four fields take
  a full row in the CP. The rows already saved hold Bard nodes:
  `php artisan apartments:types-to-text` rewrites them to their text (safe
  to run twice).
- The block has a text field «Hinweis unter der Tabelle» (`note`) that
  replaces that line, for the client's combined wording (net rents plus the
  ancillary costs). It has to be filled in the CP on production.
- The rent column is titled «Nettomietzins*»; with rents the line below the
  table gets the «* » in front automatically.
- A column only shows once a row has a value for it, so the table is
  unchanged until the client fills them in. With them, below `sm` each row
  becomes a block of label/value lines: «Wohnungstyp», «Anzahl», «Fläche»,
  «Nettomietzins» (`.apartments-stacked` in `app.css`, labels from
  `data-label`).

## Next

**Deploy to production:**
- Site on PHP ≥ 8.4 (the lock is resolved for 8.4)
- `composer install --no-dev` (no npm on the server)
- `php please updates:run 5.73.5` (content is not in git)
- In `.env`: `CACHE_DRIVER` → `CACHE_STORE`, `BROADCAST_DRIVER` →
  `BROADCAST_CONNECTION`
- `php artisan apartments:types-to-text` (the apartment types on the server
  are still Bard content; without it the «Wohnungstyp» column is empty)
- `php artisan optimize:clear`, `php please stache:refresh`
- CP users have to log in once more (session cookie name changed)
- Sign-up form: `.env` gets `DB_CONNECTION=sqlite` (remove the other `DB_*`
  lines), `QUEUE_CONNECTION=database`, `INTAKE_API_KEY` (from
  `php artisan intake:key` in liegenschaften), `APPLICATION_FAILURE_ALERT_EMAIL`,
  `APPLICATION_FORM_OPEN=false` until the go; then `touch
  database/database.sqlite && php artisan migrate --force`. Cron:
  `* * * * * php artisan schedule:run`. liegenschaften must be deployed first.

**Open (client):**
- Copy the form inherited from aporta: dog ban («Hunde sind in den
  Liegenschaften nicht erlaubt»), the parking note (mentions
  «Siedlungen mit Mobilitätskonzept»). Do they apply to KORO?
- Privacy policy: mention the sign-up data and that it goes to the
  foundation.
- Who gets the failure alert mail.
