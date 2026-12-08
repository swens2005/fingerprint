# 25. Error pages in the lab look

## Story

As a visitor who lands on a page that does not exist or does not work,
I want a page that looks like the rest of the lab and offers a way
back, so I am not left on a bare white page.

## Acceptance criteria

- [x] 403, 404, 419, 429, 500 and 503 each have a page in the night
      colors and the two fonts: a small lab name with the error number,
      one heading, one sentence and a link back to the overview.
- [x] The pages are plain Blade with the app's stylesheet: no script
      and no inline style, so the content security policy refuses
      nothing.
- [x] The link back is the app's own address, also under a subfolder.
- [x] A server error never says why.
- [x] One `main` landmark and one `h1` per page; the text meets the
      contrast of the rest of the app; no sideways scroll at 320 px.
- [x] Tests: a missing page signed in and signed out, a server error,
      and every page's markup.
- [x] Checked on the demo after the deploy: the page is styled, fits
      320 px, and its link goes back into the app.

## Not in this story

- An error during a visit inside the app (Inertia shows the error page
  in a panel over the page). In the backlog.
