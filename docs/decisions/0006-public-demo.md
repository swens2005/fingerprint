# 0006. The public demo is a separate copy in demo mode

- Status: accepted
- Date: 2026-11-28

## Context

The real app runs on its owner's computer and holds a full bank history
(ADR 0001). People who find the project should still be able to try it.
A demo login inside the real app is out of the question: there is one
account, and it sees everything.

## Decision

The demo is a second copy of the same code with its own database. One
setting, `FINGERPRINT_DEMO=true`, turns a copy into the demo:

- **Made-up data only.** `fingerprint:demo-reset` empties the database and
  fills it with an invented household (`App\Demo\Household`): 18 months
  of bank lines that end yesterday, written in the bank's layouts and put
  through the real importer and rules.
- **No account to log in to.** "Open the lab" on the sign-in page signs a
  visitor in as the demo visitor, whose password is random and never
  known. The owner account command is not used. Settings and two-factor
  are off.
- **No uploads.** A visitor cannot add a file, so nobody can put a real
  bank export on a public server by mistake. This is the one thing the
  demo cannot do that the real app can.
- **A nightly reset.** The schedule runs the reset at 03:00 Amsterdam
  time, so visitors' changes never last longer than a day.
- **A strip on every page** says it is the demo and that nothing in it is
  real.

The reset refuses to run without demo mode. In production it also refuses
a database whose name does not contain "demo", so a wrong setting cannot
point it at something else. Destructive database commands stay blocked in
production everywhere but in the demo.

`RealDataStaysLocal` (ADR 0001) already answers 503 for a production copy
that is not the demo; that does not change.

## Consequences

- Visitors share one account and can see each other's changes, including
  text they type as a category name or a rule, until the night's reset.
- The demo needs its own database, folder and scheduler line on the host,
  set up once by the owner.
- The demo's data moves with the calendar, so it never looks stale, and
  it is the same for every visitor on the same day.
