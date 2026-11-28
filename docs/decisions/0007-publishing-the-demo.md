# 0007. Publishing the demo: a sub-folder, FTPS and a reset address

- Status: accepted
- Date: 2026-11-28

## Context

The public demo (ADR 0006) goes on shared hosting next to a static site:
cPanel, PHP 8.5, MariaDB 11.4, no SSH. It lives at
`https://codelaunch.nl/fingerprint`, not on a subdomain. The app's code,
`vendor/`, `storage/` and its environment file must never be inside the
web root. Only the demo is ever published (ADR 0001).

## Decision

**Two upload folders.** CI splits each release:

| Server path (from the home folder) | Contents                                    | On the web |
| ---------------------------------- | ------------------------------------------- | ---------- |
| `~/fingerprint-app/`               | The app except `public/`, plus its env file | No         |
| `~/public_html/fingerprint/`       | The contents of `public/`                   | Yes        |

`public/index.php` looks for `../bootstrap/app.php` (true locally and in
CI) and otherwise uses `../../fingerprint-app`.

**The address comes from the workflow.** The build runs with `APP_URL`
and `ASSET_URL` set to the demo's address, so Wayfinder's routes and
Vite's assets carry `/fingerprint`. The deploy writes those two, the
cookie path and `FINGERPRINT_DEMO=true` at the top of the env file and
strips the same keys from the secret. A wrong secret cannot move the demo
or turn demo mode off.

**The rest of the env file is one secret,** `ENV_FINGERPRINT_DEMO`: the
filled-in `.env.production.example`. Nobody edits it on the server, and
the database's name is not in the repo. `scripts\set-demo-secrets.ps1`
makes it on the owner's computer.

**No migrate step: a reset address.** Without SSH, CI cannot run Artisan.
After the upload it calls `POST /_deploy/reset`, which runs
`fingerprint:demo-reset` in-process. That rebuilds the tables and fills
them with the made-up household, so it also covers every migration.

- The token is compared with `hash_equals`. An empty setting turns the
  address off.
- A wrong token, or a copy that is not the demo, gets 404.
- 5 calls a minute per address. The limiter uses the file cache, because
  the database cache table does not exist before the first reset.
- It sits outside the `web` group: no session, no cookies, no CSRF.
- CI logs are public. On an error it answers with the exception's class
  and, for a database error, the numeric driver code. The message stays
  in the server log.

**No config or route cache.** Cache files would outlive an FTPS upload.

**Checked after every deploy** with `curl`: health, the redirect to the
sign-in page inside the sub-folder, demo mode, and a script from
`/fingerprint/build`. A browser check is done by hand when the look of
the sign-in page changes; a browser in CI would be a new dependency for
one page.

## Consequences

- The owner sets up once: a database and user, the secrets script, and a
  scheduler line for `schedule:run`.
- The deploy skips with a notice until the secrets exist.
- The static site's root `.htaccess` also applies to the demo. ADR 0005
  already sends the CSP as a meta tag for that reason.
- The first upload includes `vendor/` and is slow. A change in
  `composer.lock` uploads the changed packages again.
- Locally the app runs at `/`. Only the deploy's checks cover the
  sub-folder.
