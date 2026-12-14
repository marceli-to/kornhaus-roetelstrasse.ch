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

## Next

**Deploy to production:**
- Site on PHP ≥ 8.4 (the lock is resolved for 8.4)
- `composer install --no-dev` (no npm on the server)
- `php please updates:run 5.73.5` (content is not in git)
- In `.env`: `CACHE_DRIVER` → `CACHE_STORE`, `BROADCAST_DRIVER` →
  `BROADCAST_CONNECTION`
- `php artisan optimize:clear`, `php please stache:refresh`
- CP users have to log in once more (session cookie name changed)

**Then:** the KORO sign-up form (plan in
liegenschaften.aporta-stiftung.ch `.rewrite/07-koro-applications.md`).
