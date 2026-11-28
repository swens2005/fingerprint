# Fingerprint

A personal finance manager: it imports bank exports, sorts every transaction
into a category by rules, reports per month and compares spending with three
budgets. One user. The real app runs on its owner's computer. A public demo
with made-up data is published at `codelaunch.nl/fingerprint` by a push to
`main` (ADR 0006, ADR 0007); the real app is never deployed.

## This repo is public

Everything here can be read by anyone, including the history.

- Nothing personal in code, tests, stories, ADRs, comments or commit
  messages: no real amounts, names, payees, account numbers, limits or
  circumstances. Describe features in general terms ("a limit per category
  with a warning"), never a personal rule.
- A person's own values are settings in their local database (ADR 0003).
  The repo ships only general defaults.
- Real bank data never enters the repo, a test, a fixture, the demo or an
  outside service (ADR 0001). Tests use made-up files in the same format,
  built by `Tests\Support\BankExportBuilder`.
- No links to private documents or names of private repos.
- Before every push: `git log --oneline origin/main..HEAD`, read the diff
  for anything personal, and check that `git status` shows no stray file.

## Stack

Laravel 13, PHP 8.5, Inertia 3, React 19 + TypeScript, Tailwind 4, Vite+
(`vp`: build, Oxlint, formatter), Pest, Larastan (level 7), Pint. The real
app uses SQLite. Tests use SQLite in memory locally and MariaDB 11.4 in CI,
which is what the demo will run on.

## Commands

```
php artisan test --compact     # Pest
vendor/bin/pint                # PHP code style (CI runs --test)
vendor/bin/phpstan analyse     # Larastan
npm run check                  # lint + format check (npm run check:fix to fix)
npm run types:check            # tsc
npm run test:js                # Vitest (vp test), *.test.ts next to the code
npm run build                  # production build (tests need it for the manifest)
```

All of these must pass before committing. CI runs the same set. Chain them
with `&&`, never `;`, so a failure stops the commit.

## Workflow

1. Each user story goes in `docs/stories/NN-title.md` with acceptance
   criteria, before any code. Keep the criteria as flat checkboxes.
2. Implement one story at a time, with Pest feature tests (and unit tests for
   real logic), in small commits.
3. Review each story's diff separately (correctness, security,
   accessibility) and note findings in the commit message.
4. Record significant decisions as ADRs in `docs/decisions/NNNN-title.md`.
5. Out-of-scope ideas go into `docs/backlog.md`.

## Rules

- Write American English everywhere ("math", "categorize", "color").
- Never read, print or edit a real `.env` file. Use `.env.example` for key
  names. The real app has no env file: `scripts\run-local.ps1` passes its
  settings.
- Never open, print or copy the owner's data folder
  (`%LOCALAPPDATA%\Fingerprint\`) into the repo or into test output. Use a
  throwaway folder (`run-local.ps1 -DataDir <folder>`) for local checks.
- Ask before anything hard to undo, or that touches hosting, GitHub settings
  or secrets.
- Money is integer cents; never floats (ADR 0002).
- One user only. There is no registration, no password reset and no mail;
  the account comes from settings (ADR 0004).
- A category set by hand is never overwritten by a rule.
- No account numbers in logs, error messages or test output. The app keeps
  a masked number only.
- Target WCAG 2.2 AA: keyboard support, contrast, 320 px width.
- The look (Phase 5) has a gate: nothing is styled beyond the plain
  starter look until the mock-up is approved.

## Patterns to reuse

- **Controllers** pass explicit arrays to Inertia (`present()` methods),
  never whole models.
- **Money:** `App\Support\Money\Money` parses and formats; pages get
  formatted amounts from presenters. No money math in TypeScript.
- **Forms:** link hints and errors with `aria-describedby`; focus the first
  error on submit.
- **Wayfinder:** import controllers per file, not from the folder index.

## Gotchas

- **CSP:** never add a library that injects `<style>` or `<script>` tags at
  runtime. Radix gets the nonce via `setNonce` in `app.tsx`. The policy is
  sent as a header and as a `<meta>` tag (ADR 0005).
- **MariaDB may default to MyISAM.** Laravel forces InnoDB;
  `DatabaseEngineTest` guards it and CI mirrors the MyISAM default.
- **SQLite ignores string lengths**; MariaDB in CI does not.
- **Model docblocks** use `Carbon\CarbonImmutable`; Larastan fails otherwise.
- **Vitest in CI** needs `LARAVEL_BYPASS_ENV_CHECK=1`. Tests import from
  `vite-plus/test`, never from `vitest`.
- **Upgrading Vite+:** three entries in `package.json` move together:
  `vite-plus` (exact), the `vite` alias (the value of
  `npm view vite-plus@<version> dependencies.vite`, as a dependency and
  under `overrides`) and `overrides.vitest` (`npx vp toolchain vitest`).
- **New packages:** pick a release at least two weeks old and pin it.
- **Pinned actions:** CI pins every GitHub Action to a commit. Look the
  commit up; never write one from memory.
- **PHP's built-in server and `sockets`:** with the `sockets` extension
  loaded, `php -S` (so also `artisan serve`) fails. `run-local.ps1` serves
  with a copy of php.ini that leaves it out.
- **The demo lives under `/fingerprint`.** The deploy builds with
  `APP_URL` and `ASSET_URL` set to that address and without
  `FINGERPRINT_DEMO`: with demo mode on there are no two-factor routes
  and the build fails. Never write a link by hand; use Wayfinder.
- **The deploy's reset** (`POST /_deploy/reset`) cannot be tested for
  real: `migrate:fresh` does not run inside a test's transaction. Tests
  mock the Artisan call.
- **Secret scan:** gitleaks reads any long hex string as a secret. To allow
  one, add a narrow `.gitleaks.toml` exception.
- **Test fixtures** are excluded from the formatter (`tests/Fixtures/**`).
