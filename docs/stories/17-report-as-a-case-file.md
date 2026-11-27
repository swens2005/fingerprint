# 17. The report as a case file

Phase 5. Status: done.

As the owner, I want the month report to look like a case file on paper,
so that the one page I read most stands out from the rest of the lab.

## Acceptance criteria

- [x] The report table sits on cream paper with a folder tab. It is the
      only paper in the app; everything else stays dark.
- [x] The paper is headed by the period it shows.
- [x] Each group of categories starts with an evidence tag that names the
      group. The name is written on the tag; color is never the only
      sign.
- [x] Totals stand out by weight and a light band, not by color alone.
- [x] Text on paper is dark ink and meets AA contrast, links included.
      Keyboard focus is visible on paper.
- [x] The table keeps its caption and row and column headers, and still
      scrolls sideways on a narrow screen.

## Notes

Only the page changes: the numbers, the links to the transactions and the
filters are those of story 12. `GroupTag` and the `.case-file` and
`.evidence-tag` styles are reused by the Budgets page (story 18).
