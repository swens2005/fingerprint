# 07. Import page and transaction list

Phase 2. Status: done.

As the owner, I want to upload an export in the browser and see what came
in, so that importing takes one minute a month.

## Acceptance criteria

- [x] The Import page has one file field and one button.
- [x] After an import a message says how many transactions are new and how
      many were already here.
- [x] The page lists every imported file: name, account (masked), date,
      period, new and already here.
- [x] The uploaded file is not kept after it is read.
- [x] A wrong file gives an error on the field, linked to it for screen
      readers, and focus moves to the field.
- [x] Only `.xls` files up to 10 MB are accepted.
- [x] The Transactions page lists transactions newest first, 50 a page,
      with date, name, kind, note and amount.
- [x] Search looks in the name and the note. `%` and `_` are plain text.
- [x] Pages never receive the raw description or the fingerprint.
- [x] Both pages work with the keyboard alone and at 320 px wide.
- [x] Guests are sent to the login page.

## Notes

The look is the plain starter look until the mock-up is approved (Phase 5).
