# Fingerprint

A personal finance manager. Fingerprint imports a bank export, sorts every
transaction into a category and compares each month with a budget. The name
is the pattern your spending leaves behind.

**[Try the demo](https://codelaunch.nl/fingerprint)**: a made-up household,
no account needed. It starts fresh every night.

Work in progress. Built in the open, one user story at a time.

- User stories: [`docs/stories/`](docs/stories/)
- Decisions: [`docs/decisions/`](docs/decisions/)
- Ideas for later: [`docs/backlog.md`](docs/backlog.md)

## What it does

1. **Import** a bank export without duplicates.
2. **Categorize** by rules, with a list of what is still unsorted.
3. **Report** spending per category per month, with one-off items
   switchable on and off.
4. **Budget** in three levels and show actual spending against each.

## Your data stays with you

Fingerprint runs on your own computer. The database, uploaded files and
logs live in a folder outside this repo and outside any synced folder. A
copy that is put on a web server refuses every request unless it is the
demo, which holds made-up data only. See
[decision 0001](docs/decisions/0001-real-data-stays-local.md).

Everything that describes a person's own situation (budgets, limits, rules
that name a payee) is data in that local database, never code in this repo.
See [decision 0003](docs/decisions/0003-personal-settings-are-data.md).

## Run it

Requires PHP 8.5 (with `intl`, `gd`, `bcmath`, `pdo_sqlite`), Composer and
Node 24. One command on Windows, no env file:

```
composer install
npm install
powershell -ExecutionPolicy Bypass -File scripts\run-local.ps1
```

The first run asks for a login for this computer. Fingerprint then runs at
http://127.0.0.1:8003.

## Stack

Laravel 13, PHP 8.5, Inertia 3, React 19 with TypeScript, Tailwind 4, Vite+,
Pest, Larastan and Pint. SQLite for the real app; tests also run against
MariaDB in CI, which the demo runs on.
