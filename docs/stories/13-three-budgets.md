# 13. Three budgets against actual spending

Phase 4. Status: done.

As the owner, I want a careful, a normal and a generous budget next to what
I really spend, so that I can see which level I am living at.

## Acceptance criteria

- [x] There are three budget levels: Conservative, Normal, Extravagant.
- [x] Each level can set an amount a month per spending category. An empty
      field sets no amount.
- [x] Amounts are typed as people write them ("400", "1.250,50") and
      stored as cents.
- [x] The Budgets page shows, per category, what was spent a month on
      average over a chosen range of months, next to each level.
- [x] Each amount says in words whether spending is over or under it, and
      by how much. Over is marked with the word "Warning", not by color
      alone.
- [x] Each level shows its total, whether spending in the categories it
      sets is over or under, and income minus the budget.
- [x] All amounts on the page are saved at once. One wrong amount saves
      nothing and marks its own field.
- [x] Income and transfers between own accounts are not budget lines.

## Notes

`App\Reports\BudgetComparison`. A budget amount doubles as the limit for
its category: this is the "limit per category with a warning" from
decision 0003. Which categories get an amount, and how much, is the owner's
data.
