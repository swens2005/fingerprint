# 15. What changed between two periods

Phase 4. Status: done.

As the owner, I want to compare two periods, so that I can see what got
more expensive and what I cut back on.

## Acceptance criteria

- [x] Two ranges of months can be chosen. Without a choice the last three
      months are compared with the three before.
- [x] Per category the page shows the monthly average in each period and
      the difference, largest change first.
- [x] The difference is written out ("€120.00 more a month").
- [x] One-off categories can be left out.
- [x] Categories that appear in only one period are shown as new or gone.
- [x] Income is listed apart from spending. Transfers between own accounts
      are in neither. Unsorted money counts as spending.
- [x] Each list ends with a total a month, the same figure as on the Report
      page.
- [x] A wrong month falls back to the default; a range the wrong way round
      is turned.
- [x] The tables can be read with a screen reader (caption, row and column
      headers) and scroll sideways at 320 px. The two periods are two
      labeled groups of fields.

## Notes

`App\Reports\PeriodComparison`, built on `MonthlyReport`. Spending is
turned around as in the budgets: "more" means more money went out. The
periods may overlap or differ in length; averages make them comparable.
