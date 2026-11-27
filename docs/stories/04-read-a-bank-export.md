# 04. Read a bank export

Phase 2. Status: done.

As the owner, I want the app to read the file my bank gives me, so that I
never retype a transaction.

## Acceptance criteria

- [x] The reader takes ABN AMRO's XLS download: one sheet, a header row and
      eight columns (account number, currency, transaction date, value
      date, start balance, end balance, amount, description).
- [x] Dates written as numbers like 20260131 become dates.
- [x] Amounts and balances become integer cents, exactly, also for amounts
      a float cannot hold (0.10, 19.99).
- [x] An account number written as a number or as text is read.
- [x] Empty rows at the end are ignored.
- [x] A file is read completely or not at all: one bad row refuses it.
- [x] A refused file gets a message a person can act on: not an XLS file,
      wrong columns, no transactions, or which row is wrong and why.
- [x] An error message names a row number, never a cell's contents.
- [x] A row whose start balance plus amount is not its end balance refuses
      the file.
- [x] Tests use made-up files built in code in the bank's layout.

## Notes

`App\Import\AbnAmro\XlsReader`, `App\Support\Money\Money::fromDecimal`,
`Tests\Support\BankExportBuilder`. The spreadsheet library is pinned to a
release that was more than two weeks old when added.
