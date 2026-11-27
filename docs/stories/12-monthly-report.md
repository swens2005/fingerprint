# 12. Monthly report

Phase 4. Status: done.

As the owner, I want to see what each category cost per month, so that I
know where the money goes.

## Acceptance criteria

- [x] The Report page shows a table: a row per category, a column per
      month, then a total and a monthly average.
- [x] Any range of whole months can be chosen, up to 36. Without a choice
      it shows the last six months that have transactions.
- [x] A range given the wrong way round is turned; a wrong value falls
      back to the default.
- [x] Categories are grouped (income, transfers, bills, food, debt,
      extras) with a total per group.
- [x] Refunds are counted in the category of the purchase.
- [x] Three lines close the table: income, spending and what is left.
      Transfers between own accounts are in neither.
- [x] Unsorted transactions have their own row and count as spending.
- [x] One-off categories can be switched off. The page then says how much
      was left out.
- [x] A category's name links to its transactions.
- [x] The last day of a month is included (SQLite keeps dates as text).
- [x] Amounts are formatted on the server. The table can be read with a
      screen reader (caption, row and column headers) and scrolls sideways
      at 320 px.
- [x] The overview page shows how much is imported and how much is
      unsorted, with links.

## Notes

`App\Reports\MonthlyReport`, `App\Reports\Period`. Sums are made in PHP,
because month functions differ between SQLite and MariaDB.
