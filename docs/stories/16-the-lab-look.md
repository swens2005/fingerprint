# 16. The lab look

Phase 5. Status: done.

As the owner, I want the app to look like the approved mock-up, a modern
forensic lab at night, so that it is pleasant to use and has its own face.

## Acceptance criteria

- [x] One dark look: night blue pages, cream text, amber for actions, teal
      for links and marks, steel blue for small labels. There is no light
      version.
- [x] Two fonts, served by the app itself: Bricolage Grotesque for
      headings, Figtree for everything else. Amounts use tabular digits.
- [x] The sidebar shows the badge, the name, and the nine pages with their
      own icons. The page you are on is marked by more than color.
- [x] The Transactions link shows how many transactions are unsorted, as a
      number with a spoken label.
- [x] Every page has a small lab name above its plain title ("Case file"
      above "Report"). The plain title stays the page's heading.
- [x] The sign-in page shows the lab door picture next to the form. The
      picture is decoration and has no text alternative.
- [x] The browser tab and the home screen icon show the badge.
- [x] Text and controls meet WCAG 2.2 AA contrast on every background, and
      keyboard focus is always visible.
- [x] Pages still work at 320 px wide.
- [x] No inline styles or scripts are added: the content security policy
      stays as strict as it was.

## Notes

The colors are CSS variables in `resources/css/app.css`, mapped onto the
starter kit's names (`--background`, `--primary`, ...) so existing
components pick them up. Contrast was checked pair by pair when the style
sheet was approved. Pictures live in `resources/images` and go through
Vite, so they keep working when the app is served from a subfolder.
