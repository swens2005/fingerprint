# 20. A made-up household

Phase 5. Status: done.

As a visitor of the public demo, I want to see the app full of believable
transactions, so that I can judge what it does without anybody's real
money on the screen.

## Acceptance criteria

- [x] `App\Demo\Household` writes 18 months of bank lines for an invented
      household, ending on a given day. Every name of a person, landlord
      or employer and every amount is invented; shops and utilities may be
      large public brands, as in the starter rules.
- [x] The lines come in the bank's three description layouts and go
      through the same importer as an uploaded file, so the demo shows
      what the real parser and rules do.
- [x] The same end day always gives the same lines: nothing in it is
      random between two runs.
- [x] The household has what the pages need to show something: pay every
      four weeks, rent, bills and subscriptions that repeat, groceries
      and shops at changing amounts, savings transfers, a refund, a move
      to another home with one-off costs, and a few lines no rule knows.
- [x] `App\Demo\DemoData::fill()` puts it all in an empty database: the
      starter categories and rules, a few rules of the household's own,
      the lines, some lines sorted by hand as one-off costs, and amounts
      for the three budgets.
- [x] After filling, more than nine in ten lines are sorted, some are
      unsorted, the Recurring list has payments going out and coming in,
      and every month of the 18 has spending.
- [x] Running balances are right from the first line to the last.

## Notes

No file is written: the importer gets a second way in that takes the
lines directly. A file upload still goes through the reader first.

The demo itself (signing in, what is switched off, the nightly reset) is
story 21. Publishing it is story 22.
