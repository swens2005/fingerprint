# 09. Rules

Phase 3. Status: done.

As the owner, I want transactions sorted for me, so that I only look at
the ones the app could not place.

## Acceptance criteria

- [x] A rule is a text and a category. It fits a transaction when the text
      is found in its name or note, ignoring case.
- [x] The text is looked for in "NAME | NOTE", so a rule ending in " |"
      matches the end of a name only.
- [x] Rules are tried in order; the first one that fits wins.
- [x] New transactions are sorted when they are imported.
- [x] Adding, changing, moving or removing a rule sorts all transactions
      again and says how many changed.
- [x] A new rule goes to the top of the list.
- [x] A rule can be moved up and down with buttons; focus stays on the
      button.
- [x] The Rules page shows how many transactions each rule sorted. The
      edit page shows in how many transactions the text is found.
- [x] A text needs at least 2 characters and at most 120.
- [x] A transaction no rule fits stays unsorted.

## Notes

`App\Categorize\Categorizer`.
