# 0003. Personal settings are data, not code

- Status: accepted
- Date: 2026-11-27

## Context

The repo is public from its first commit. A finance app is shaped by its
owner's life: which payees mean rent, what the budget is, which category
needs a limit. If any of that sat in the code, the repo would describe a
person.

## Decision

The code holds **mechanisms**. Everything that describes one person's
situation is **data in their local database**.

| In the repo (general)                                                 | In the local database (personal)                      |
| --------------------------------------------------------------------- | ----------------------------------------------------- |
| "A rule matches text and sets a category"                             | A rule that names a landlord, an employer or a person |
| A starter set of categories and rules for common shops and bill types | The owner's own categories and rules                  |
| "A category can have a monthly limit with a warning"                  | Which category has a limit, and how much              |
| "Three budget levels"                                                 | The amounts in each                                   |
| "A category can be marked one-off"                                    | Which spending was one-off                            |

Rules that follow from this:

- Features are named generally. No feature, class, test or story is named
  after a personal circumstance.
- The starter rules shipped in the repo name only well-known public brands
  and generic words (a supermarket chain, "insurance"), never a private
  person or a small local payee.
- Personal rules can be loaded from a file in the data folder with
  `php artisan fingerprint:rules import <file>`, so they can be kept and restored
  without ever being in the repo.
- Stories, ADRs and commit messages describe behavior, with made-up
  examples.
- CI runs a secret scan. Before a push, the diff is read for names,
  amounts and account numbers.

## Consequences

- A fresh install is useful to anyone, and shows nothing about its author.
- The owner's setup takes one extra step: loading their rules file.
- A check against real data is reported in general terms only.
