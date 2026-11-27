# 06. Import without duplicates

Phase 2. Status: done.

As the owner, I want to import a new export every month without worrying
about overlap, so that every transaction is in the app exactly once.

## Acceptance criteria

- [x] Importing a file creates the account (once), a record of the import
      and one transaction per row.
- [x] The app keeps a masked account number and a hash of it, never the
      number itself.
- [x] Importing the very same file again changes nothing and says so.
- [x] Importing a file that overlaps an earlier one adds only the rows that
      are new, and counts the rest as already here.
- [x] Two equal payments on the same day stay two transactions.
- [x] Rows that are equal in every cell are counted, not merged, and a
      later overlapping file gives the same count.
- [x] A file with more than one account is refused.
- [x] A refused file leaves nothing behind: no account, import or
      transaction.
- [x] `php artisan fingerprint:import <file>` does the same from the
      command line and prints counts only.

## Notes

`App\Import\Importer`. A transaction's fingerprint is a hash of everything
the bank says about the line, balances included, plus its count among equal
lines in the file.
