# 24. Unsorted money counts by its direction

## Story

As the owner, I want money without a category to count as income when
it came in and as spending when it went out, so the totals are right
before everything is sorted.

## Why

Stories 12 and 15 counted all unsorted money as spending. An unsorted
payment that came in then made spending look smaller, instead of
making income larger. What is left over was right; the two totals
above it were not.

## Acceptance criteria

- [x] In the Report, unsorted money that came in is added to Income and
      unsorted money that went out to Spending. "Left over" does not
      change.
- [x] The Unsorted row still shows the two together, as every category
      row does, and still links to the unsorted transactions.
- [x] In Compare, unsorted money that came in is a line in the income
      list, and unsorted money that went out a line in the spending
      list. The totals match the Report.
- [x] Budgets are not touched: they compare categories only.
- [x] Tests cover a period with unsorted money in both directions.

## Not in this story

- Telling a refund from income before it is sorted: an unsorted refund
  counts as income until it has a category.
