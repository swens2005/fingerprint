# 03. Runs on this computer only

Phase 1. Status: done.

As the owner, I want to start the app with one command and know that my
data stays in one folder on my computer, so that I never have to wonder
where my bank history is.

## Acceptance criteria

- [x] `scripts\run-local.ps1` starts the app at `http://127.0.0.1:8003`
      with no env file.
- [x] The database, uploaded files, logs, cache, app key and login hash
      all live in one data folder outside the repo.
- [x] The script refuses a data folder inside the repo or inside OneDrive.
- [x] The first run asks for a name, an email and a password. The password
      is never put on a command line; only its hash is kept.
- [x] Later runs migrate, update the account and start the server without
      asking anything.
- [x] `-DataDir` uses another data folder, for a throwaway copy.
- [x] A copy running as production answers 503 to every request unless it
      is in demo mode.
- [x] The server works when PHP has the `sockets` extension loaded.

## Notes

See decision 0001. The 503 rule is the `RealDataStaysLocal` middleware.
