# 18. Budgets on the lab bench

Phase 5. Status: done.

As the owner, I want each category's budgets drawn as a test tube with
marks, so that I see at a glance which level my spending reaches.

## Acceptance criteria

- [x] The Budgets page shows a card per spending category instead of one
      wide table: the name, its group as an evidence tag, what was spent a
      month, and a field per budget level.
- [x] A category with at least one amount gets a test tube: the liquid is
      what was spent, each level with an amount is a mark.
- [x] A sentence under the tube names the first level the spending fits
      in, or warns in words that it is over every level that is set.
- [x] The tube has a text alternative with the amounts. Nothing is told by
      color alone.
- [x] Each field keeps its label, its over or under line and its own
      error, and all amounts are still saved at once.
- [x] The totals per level are three cards under the list, with the same
      figures as before.
- [x] The positions in the tube are worked out on the server, in whole
      numbers. The page does no math on money.
- [x] The cards fit a 320 px screen: the tube and the fields stack.

## Notes

`App\Reports\Meter` turns "spent" and the level amounts into thousandths
of the tube's width. The tube is 12% longer than its largest value, so the
last mark is never on the rim. The same tube is used on the Overview
(story 19).
