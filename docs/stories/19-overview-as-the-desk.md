# 19. The overview as the desk

Phase 5. Status: done.

As the owner, I want the first page to show what needs me and how the
month is going, so that I do not have to open three pages to find out.

## Acceptance criteria

- [x] The page opens with the lab picture behind its title and one line:
      how many transactions there are and which dates they cover.
- [x] Four tiles: unsorted transactions (with a button to sort them),
      categories, rules, and the last import with its date and how many
      transactions were new.
- [x] When nothing is unsorted, the first tile says so with a picture
      instead of a number.
- [x] "The month against your budgets" shows the newest month with data:
      up to three budgeted categories, the ones where the most was spent,
      each as a test tube with the sentence from story 18.
- [x] Without any budget amount the box says so and links to Budgets.
- [x] "Due next" lists up to four repeating payments that are expected
      next, with name, interval, amount and date. Hidden payments, stopped
      ones and transfers between own accounts are left out.
- [x] An app with no transactions shows a picture, one sentence and a
      button to import.
- [x] Pictures are decoration. The boxes are headed sections; the tiles
      and lists are real lists.
- [x] The page works at 320 px wide: tiles and boxes stack, the picture
      fades behind the text.

## Notes

"Today" is the last imported day, as on the Recurring page: the app knows
nothing later. The tubes reuse `BudgetComparison` over a period of one
month and `Meter` from story 18.
