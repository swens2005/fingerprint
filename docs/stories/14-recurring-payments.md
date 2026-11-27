# 14. Recurring payments

Phase 4. Status: next.

As the owner, I want to see which payments come back and when the next one
is due, so that no bill surprises me.

## Acceptance criteria

- [ ] The app finds payments that repeat: the same name, about the same
      amount, at a steady interval (monthly, every four weeks, every two
      months, yearly).
- [ ] A Recurring page lists them with the usual amount, the interval, the
      last date and the next expected date.
- [ ] Income that repeats is listed too, apart from spending.
- [ ] A payment that is more than one interval late is marked "stopped or
      late", in words.
- [ ] The list is worked out again after every import.
- [ ] A payment can be hidden from the list.
- [ ] The page shows what recurring spending adds up to a month.

## Notes

Table `recurring` from the build plan: name, usual amount in cents,
interval, last seen, expected next. A salary paid every four weeks comes 13
times a year, not 12: the monthly figure must use the interval.
