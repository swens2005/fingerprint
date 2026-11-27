# 11. A personal rules file

Phase 3. Status: done.

As the owner, I want to keep my own categories and rules in a file on my
computer, so that I can load them into a fresh install and back them up,
without them ever being in the repo.

## Acceptance criteria

- [x] `php artisan fingerprint:rules import <file>` loads categories and
      rules from a JSON file and applies the rules.
- [x] Categories that exist by name are updated; new ones are added.
- [x] Rules are added after the ones that are here, in the file's order.
      `--replace` removes the existing rules first.
- [x] A file with a mistake changes nothing. The message names the entry
      by number and never repeats its text.
- [x] `php artisan fingerprint:rules export <file>` writes the same format.
- [x] `php artisan fingerprint:rules apply` sorts all transactions again.
- [x] The commands print counts only.

## Notes

`App\Categorize\RulesFile`. On the owner's computer, a rules file made from
an earlier hand-checked analysis was loaded into a throwaway database
together with the same export: every transaction got the same category as
in that analysis. See decision 0003.
