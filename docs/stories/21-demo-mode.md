# 21. Demo mode

Phase 5. Status: done.

As a visitor, I want to step into a copy of the app without an account,
so that I can try it. As the owner, I want that copy unable to hold
anything real, so that it is safe to leave online.

## Acceptance criteria

- [x] One setting, `FINGERPRINT_DEMO=true`, makes a copy the demo. Without
      it nothing below exists: the button's address answers 404.
- [x] In the demo the sign-in page shows one button, "Open the lab",
      instead of the form. It signs the visitor in as the demo visitor,
      whose password is random and known to nobody.
- [x] Every page in the demo carries a strip that says it is the demo,
      that every name and amount is made up, and that it starts fresh
      every night.
- [x] Uploading a file is off in the demo: the Import page says so
      instead of showing the form, and the server refuses an upload
      whatever the page shows.
- [x] The shared account's settings and two-factor are off in the demo,
      and the menu has no Settings entry.
- [x] Everything else works as in the real app: sorting by hand, rules,
      categories, budgets, hiding a recurring payment.
- [x] `php artisan fingerprint:demo-reset` empties the database and fills
      it with the made-up household of story 20, ending yesterday. It
      refuses to run without demo mode, and in production it refuses a
      database whose name does not contain "demo".
- [x] In the demo the schedule runs that reset every night at 03:00
      Amsterdam time. The real app has no schedule.
- [x] The strip and the button work with a keyboard, the strip is read by
      a screen reader as a note, and both fit at 320 px.

## Notes

Visitors share one account, so they see each other's changes until the
night's reset. Nothing in it is real. See ADR 0006.

Publishing the demo is story 22.
