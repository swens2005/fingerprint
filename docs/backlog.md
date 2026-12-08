# Backlog

Ideas that are out of scope for the current phase. Anything not in a story
lands here instead of in the build.

- Entering credit card purchases by hand, for cards whose bank offers no
  download.
- Export to Excel.
- A yearly view.
- Importing more than one account, with transfers between them matched.
- Other banks' export formats (the importer is built around a reader per
  format, so a new one is a new class).
- Passkeys as a second way to sign in.
- Dark mode (the starter kit's appearance toggle was removed; the look is
  decided in Phase 5).
- Starter-kit two-factor setup dialog: the code input has no name or id
  (browser warning), and the confirm-password form has no username field
  (autofill note). Fix in the accessibility pass.
- Recurring payments: weekly and quarterly intervals; two payments of the
  same amount to one name on the same day (now not found); a run with one
  skipped payment.
- A backup button that writes a dated copy of the database to a folder the
  owner picks.
- An error during a visit inside the app: Inertia shows the error page
  in a panel over the page. Show it as a full page instead (story 25
  covers errors on a fresh page load).
