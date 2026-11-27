# 14. Recurring payments

Phase 4. Status: done.

As the owner, I want to see which payments come back and when the next one
is due, so that no bill surprises me.

## Acceptance criteria

- [x] The app finds payments that repeat: the same name, about the same
      amount, at a steady interval (monthly, every four weeks, every two
      months, yearly).
- [x] A Recurring page lists them with the usual amount, the interval, the
      last date and the next expected date.
- [x] Income that repeats is listed too, apart from spending.
- [x] Transfers between own accounts that repeat are listed apart and count
      as neither.
- [x] A payment that is more than one interval late is marked "stopped or
      late", in words.
- [x] The list is worked out again after every import.
- [x] A payment can be hidden from the list, and shown again. It stays
      hidden when the list is worked out again.
- [x] The page shows what recurring spending adds up to a month. Hidden and
      stopped payments are not counted.
- [x] A name links to its transactions.
- [x] The tables can be read with a screen reader (caption, row and column
      headers) and scroll sideways at 320 px. After hiding, focus goes to
      the next row.

## Notes

Table `recurring` from the build plan: name, usual amount in cents,
interval, last seen, expected next. A salary paid every four weeks comes 13
times a year, not 12: the monthly figure must use the interval.

How it decides (`App\Recurring\Detector`):

- Payments are grouped by name and direction, then by amount. "About the
  same" is within a fifth, plus one euro of slack. Two subscriptions at one
  company are two lines.
- Only the latest unbroken run counts. It takes three payments in a row, or
  two for a yearly one.
- Days between payments: 25 to 35 is a month (an average under 29 is four
  weeks), 55 to 66 is two months, 350 to 380 is a year.
- The usual amount is the median of the run.
- "Today" is the last imported day: the app knows nothing later.
- A payment three intervals overdue is no longer listed. A price change of
  more than a fifth starts a new line and drops the old one.
