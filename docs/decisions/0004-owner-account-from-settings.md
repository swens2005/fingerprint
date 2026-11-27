# 0004. The one account comes from settings

- Status: accepted
- Date: 2026-11-27

## Context

Fingerprint has one user. Registration, password reset by mail and profile
editing are all ways for a second account to appear or for an account to be
taken over, and none of them is needed. The app sends no mail.

The app listens on `127.0.0.1`, but other software on the same computer can
reach that address, and a browser page on another site can try to. A login
is still worth having.

## Decision

- There is **no registration, no password reset and no profile editing**.
  Those Fortify features are off and their routes do not exist.
- The single account is created or updated by
  `php artisan fingerprint:owner` from three settings: `OWNER_NAME`,
  `OWNER_EMAIL` and `OWNER_PASSWORD_HASH`.
- The password is only ever given as a **bcrypt hash**. The command refuses
  plain text, a hash with more rounds than the app uses, missing settings,
  and a database that already has more than one user.
- `scripts\run-local.ps1` asks for the login once, hashes the password
  without putting it on a command line, keeps the hash in the data folder
  and runs the command on every start.
- Two-factor sign-in stays available and is left alone by the command.
- Sign-in attempts are rate limited.

## Consequences

- Changing the password means deleting `owner.key` in the data folder and
  starting the app again.
- The demo will get its shared account the same way, with two-factor off.
