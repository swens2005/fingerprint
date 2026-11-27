# 05. Understand the three description layouts

Phase 2. Status: done.

As the owner, I want to see who a payment went to and what it was for, so
that I can recognize it without reading the bank's raw text.

## Acceptance criteria

- [x] Slash fields (`/TRTP/.../NAME/.../REMI/...`) give the payment type,
      the name and the note. A slash inside a value is kept.
- [x] Labeled text (`SEPA Overboeking ... Naam: ... Omschrijving: ...`)
      gives the first line as the kind, then the name and the note.
- [x] A name cut by the bank's fixed line width is joined with one space.
- [x] A name that runs straight into the next label is still found.
- [x] A label that appears inside a note does not replace the real one.
- [x] Card payments (`BEA`, `eCom`, `GEA`) give the shop and the place.
- [x] A card payment that ends in a date or time has no place.
- [x] Anything else is kept as "OTHER" with the first 40 characters.
- [x] Every example in the tests is made up.

## Notes

`App\Import\AbnAmro\DescriptionParser`. On the owner's computer the reader
and the parser were compared with an earlier hand-checked list of the same
export: every row matched on date, amount, kind, name and note.
