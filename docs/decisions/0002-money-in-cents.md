# 0002. Money is integer cents

- Status: accepted
- Date: 2026-11-27

## Context

A finance app adds up thousands of amounts. Floating-point numbers cannot
hold most decimal amounts exactly (0.1 + 0.2 is not 0.3), so sums drift by
a cent and totals stop matching the bank's.

Bank exports give amounts as decimal numbers in a spreadsheet cell, which a
reader hands over as a float.

## Decision

- Every amount is stored, passed and added as an **integer number of
  cents**, signed: money out is negative, money in is positive, as the bank
  books it.
- A float exists in exactly one place: where a spreadsheet cell is read.
  It is rounded to cents at once (`Money::fromDecimal`) and never used
  again.
- Database columns for money are `bigInteger`, named with a `_cents`
  suffix.
- Averages and shares are worked out with integer division, rounding half
  away from zero, in one place (`App\Support\Money\Money`).
- Pages receive formatted strings from the server. There is no money math
  in TypeScript.
- One currency (euro). A currency column is not added until a second
  currency is real.

## Consequences

- Totals in the app match the bank's to the cent.
- Formatting and parsing live in one class with unit tests.
- Budget amounts are entered as text ("1.250,50" or "1,250.50") and parsed
  to cents on the server.
