<?php

use App\Import\AbnAmro\DescriptionParser;

// Every name, number and note below is made up.

function parsed(string $description): array
{
    $result = (new DescriptionParser)->parse($description);

    return [$result->kind, $result->counterparty, $result->memo];
}

/** Fixed-width lines glued together, as the bank writes them. */
function lines(string ...$lines): string
{
    return rtrim(implode('', array_map(fn (string $line) => str_pad($line, 33), $lines)));
}

test('slash fields give the type, the name and the note', function () {
    expect(parsed('/TRTP/iDEAL/IBAN/NL00TEST0123456789/BIC/TESTNL2A/NAME/Bike Shop via Pay/REMI/Order 1234 Bike Shop/EREF/01-02-2026 10:00 0001'))
        ->toBe(['iDEAL', 'Bike Shop via Pay', 'Order 1234 Bike Shop']);
});

test('slash fields keep a slash inside a value', function () {
    expect(parsed('/TRTP/SEPA OVERBOEKING/IBAN/NL00TEST0123456789/BIC/TESTNL2A/NAME/A/B Services/REMI/Invoice 12/34/EREF/NOTPROVIDED'))
        ->toBe(['SEPA OVERBOEKING', 'A/B Services', 'Invoice 12/34']);
});

test('slash fields without a note give an empty note', function () {
    expect(parsed('/TRTP/SEPA Incasso algemeen doorlopend/CSID/NL00ZZZ000000000000/NAME/Water Company/MARF/M-1/IBAN/NL00TEST0123456789/EREF/E-1'))
        ->toBe(['SEPA Incasso algemeen doorlopend', 'Water Company', '']);
});

test('labels give the first line as kind, then name and note', function () {
    expect(parsed(lines('SEPA Overboeking', 'IBAN: NL00TEST0123456789', 'BIC: TESTNL2A', 'Naam: J TESTER', 'Omschrijving: Dinner last week', 'Kenmerk: 0001')))
        ->toBe(['SEPA Overboeking', 'J TESTER', 'Dinner last week']);
});

test('a name that is cut by the line width is joined with one space', function () {
    $description = 'SEPA iDEAL                       IBAN: NL00TEST0123456789        BIC: TESTNL2A                    Naam: A Very Long Company Name   That Wraps                      Omschrijving: Order 5';

    expect(parsed($description))->toBe(['SEPA iDEAL', 'A Very Long Company Name That Wraps', 'Order 5']);
});

test('a name that runs into the next label is still found', function () {
    expect(parsed('SEPA Incasso algemeen doorlopend Incassant: NL00ZZZ000000000000  Naam: Energy Company B.V.Machtiging: M-1                Omschrijving: Advance March     IBAN: NL00TEST0123456789'))
        ->toBe(['SEPA Incasso algemeen doorlopend', 'Energy Company B.V.', 'Advance March']);
});

test('a label inside the note does not replace the real one', function () {
    expect(parsed(lines('SEPA Overboeking', 'IBAN: NL00TEST0123456789', 'Naam: Landlord Ltd', 'Omschrijving: Rent Naam: someone', 'Kenmerk: 7')))
        ->toBe(['SEPA Overboeking', 'Landlord Ltd', 'Rent']);
});

test('labels without a note give an empty note', function () {
    expect(parsed(lines('SEPA Periodieke overb.', 'IBAN: NL00TEST0123456789', 'Naam: Savings')))
        ->toBe(['SEPA Periodieke overb.', 'Savings', '']);
});

test('a card payment gives the shop and the place', function () {
    expect(parsed(lines('BEA, Betaalpas', 'Corner Bakery,PAS123', 'NR:TEST01, 01.02.26/12.34', 'TESTSTAD')))
        ->toBe(['BEA', 'Corner Bakery', 'TESTSTAD']);
});

test('an online card payment without a card number', function () {
    expect(parsed('eCom, Apple Pay                  Online Store 123                 NR:TEST02, 01.02.26/09.15        TESTDORP'))
        ->toBe(['eCom', 'Online Store 123', 'TESTDORP']);
});

test('a cash withdrawal', function () {
    expect(parsed(lines('GEA, Betaalpas', 'Cash Machine 12,PAS123', 'NR:TEST03, 01.02.26/18.00', 'TESTSTAD')))
        ->toBe(['GEA', 'Cash Machine 12', 'TESTSTAD']);
});

test('a card payment that ends in a time has no place', function () {
    expect(parsed('BEA, Betaalpas                   Kiosk,PAS123                     NR:TEST04, 01.02.26/07.45'))
        ->toBe(['BEA', 'Kiosk', '']);
});

test('anything else is kept, shortened to 40 characters', function () {
    expect(parsed('TEST BANK N.V.                   Account costs for the first quarter of the year'))
        ->toBe(['OTHER', 'TEST BANK N.V. Account costs for the fir', '']);
});
