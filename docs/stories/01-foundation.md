# 01. Foundation

Phase 1. Status: done.

As the developer, I want a repo with the usual checks from the first
commit, so that every later story is built and reviewed the same way.

## Acceptance criteria

- [x] A Laravel 13 app with Inertia 3, React 19 and TypeScript that builds
      and shows one page behind the login.
- [x] Pint, Larastan (level 7), Oxlint and the formatter, `tsc`, Vitest and
      Pest all pass locally.
- [x] CI runs the same checks on every push and pull request, plus a
      secret scan, with Pest against MariaDB 11.4.
- [x] CI has no deploy job: nothing is hosted yet.
- [x] Every GitHub Action is pinned to a commit, and every job has a time
      limit.
- [x] The README says what the app is and how to run it.
- [x] `CLAUDE.md` holds the rules for a public repo: nothing personal in
      code, tests, docs or commit messages.
- [x] Decision records exist for local data (0001), money in cents (0002),
      personal settings as data (0003), the one account (0004) and the
      Content-Security-Policy (0005).

## Notes

The skeleton is the same one the studio's other Laravel apps start from:
the Laravel React starter kit with registration, password reset, profile
editing and the appearance toggle removed.
