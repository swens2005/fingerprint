# 08. Categories

Phase 3. Status: done.

As the owner, I want my own list of budget lines, so that reports are in
my words.

## Acceptance criteria

- [x] A category has a name, a group (income, transfers between own
      accounts, bills, food, debt, extras) and a one-off flag.
- [x] The Categories page lists them in order with how many transactions
      and rules each has.
- [x] A category can be added, renamed, moved to another group, marked
      one-off and removed.
- [x] Names are unique and at most 80 characters.
- [x] Removing a category removes its rules and makes its transactions
      unsorted. The page says how many before it happens.
- [x] A fresh install gets a starter set of general categories and rules,
      once, and only when there are none.
- [x] The starter set names only large public brands and common words.

## Notes

`App\Categorize\StarterSet`, installed by `run-local.ps1` through
`php artisan fingerprint:rules starter`. See decision 0003.
