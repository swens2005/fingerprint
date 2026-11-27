# 0001. Real data stays on the owner's computer

- Status: accepted
- Date: 2026-11-27

## Context

Fingerprint holds a full history of someone's bank transactions. That is
among the most sensitive data a person has: it shows where they live, who
pays them, what they owe and how they spend. The app has one user and no
need to be reachable from anywhere else.

The repo is public, and a demo will be public too. Both must be useful
without containing anything real.

## Decision

1. **The real app runs locally.** It is started by `scripts\run-local.ps1`,
   listens on `127.0.0.1` only, and uses SQLite.
2. **One data folder, outside the repo.** The database, uploaded files,
   logs, cache, the app key and the login hash all live in one folder
   (by default `%LOCALAPPDATA%\Fingerprint\app`). Laravel's storage path is
   pointed there, so nothing with real data is written inside the repo.
3. **Not in a synced folder.** The run script refuses a data folder inside
   the repo or inside OneDrive. A sync client can corrupt a database file
   that is in use, and syncing would send the data off the computer.
4. **A hosted copy must be the demo.** The `RealDataStaysLocal` middleware
   answers 503 to every request when the app runs as production without
   `FINGERPRINT_DEMO=true`. The demo holds made-up data only and, when it
   is built, will not accept uploads.
5. **Nothing real in the repo.** Tests, fixtures and demo data are made
   up. A made-up export in the bank's format is built in code for tests.
6. **No outside services.** The app sends no transaction data anywhere:
   no analytics, no error reporting service, no remote fonts or scripts.

## Consequences

- Backups are the owner's job. A backup button is in the backlog.
- There is no deploy for the real app, and CI has no deploy job until the
  demo exists.
- Checking the app against real data can only happen on the owner's
  computer. The results of such a check are described in general terms
  ("all rows matched"), never copied into the repo.
- Logs may contain transaction details in an error trace. They stay in the
  data folder for that reason.
