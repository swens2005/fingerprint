# 22. Publish the demo

Phase 5. Status: done.

As a visitor, I want to open the demo at a public address, so that I can
try Fingerprint without installing anything. As the owner, I want a push
to publish it by itself, so that the demo always shows the current app.

## Acceptance criteria

- [x] The demo's address is `https://codelaunch.nl/fingerprint`. The app
      works under that sub-path: links, forms, pictures, fonts and the
      session cookie all stay inside `/fingerprint`.
- [x] A push to `main` that passes every check builds the demo and
      uploads it over FTPS: the app outside the web root, `public/`
      inside it (ADR 0007).
- [x] Until every deploy secret exists the deploy job skips with a
      notice. It does not fail, and nothing is uploaded.
- [x] The deploy writes the demo's settings itself: its address, the
      cookie path and `FINGERPRINT_DEMO=true`. The secret cannot turn demo
      mode off.
- [x] After the upload the deploy calls `POST /_deploy/reset` with a
      token. That runs `fingerprint:demo-reset`: there is no separate
      migrate step.
- [x] The reset address answers 404 without the right token, with an
      empty token setting, and in a copy that is not the demo. It starts
      no session, is limited to 5 calls a minute, and never puts an error
      message in its answer.
- [x] After the reset the deploy checks the live demo: `/up` answers, a
      guest lands on the sign-in page inside `/fingerprint`, the page is
      in demo mode, and its scripts load from `/fingerprint/build`.
- [x] `scripts\set-demo-secrets.ps1` asks the owner for the FTP account
      and the demo's database, makes a new app key and token, and sends
      them to GitHub. It refuses a database whose name does not contain
      "demo". Nothing is printed or saved.
- [x] A shared link shows a picture, a title and one line about the app
      (`public/og.jpg`, 1200 x 630).
- [x] The owner has made the database, run the script and added the
      scheduler line on the host.
- [x] The demo is live: checked in a browser at 1280 and 320 px, with no
      console error and no blocked script or style.
- [x] The README links to the demo.

## Notes

Visitors share one account. Text one visitor types (a category name, a
rule) is seen by the next until the reset at 03:00. The owner accepted
that before publishing; see ADR 0006.

The first upload sent the whole app, `vendor/` included, and took about
half an hour. Its first try stopped on a timeout from the host and
passed when the job ran again. Later uploads send only what changed.

Checked live after the first deploy: the sign-in page, then all nine
pages through the menu at 1280 and 320 px. No console message, no
blocked script or style, no broken picture or font, nothing wider than
the screen and no link outside `/fingerprint`.

Checked before the first deploy in a throwaway copy laid out like the
host (production mode, an empty database, served under `/fingerprint`):
the reset built and filled the tables, the smoke test passed, and every
page, picture, font, link and form stayed inside the sub-folder at 1280
and 320 px.

The Switchboard line is story 23.
