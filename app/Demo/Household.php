<?php

namespace App\Demo;

use App\Import\BankRow;
use Carbon\CarbonImmutable;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The public demo's household: 18 months of bank lines that nobody ever
 * paid. Every person, landlord, employer and amount is invented; shops and
 * utilities are large public brands, as in the starter rules. Real bank
 * data never comes near the demo
 * (docs/decisions/0001-real-data-stays-local.md).
 *
 * The lines are written the way the bank writes them, in its three
 * description layouts, so the demo shows what the real parser and rules do
 * with them.
 *
 * Nothing is random between two runs: the same end day gives the same
 * lines, and a later end day in the same month only adds days.
 */
final class Household
{
    public const string ACCOUNT_NUMBER = '123456789';

    public const int MONTHS = 18;

    public const string EMPLOYER = 'Noordzee Atelier B.V.';

    public const string OLD_LANDLORD = 'Woonstichting De Kade';

    public const string NEW_LANDLORD = 'Lindenhof Vastgoed B.V.';

    public const string MOVERS = 'Verhuisservice De Sjouwers';

    /** The household moves at the start of this month, counted from 0. */
    private const int MOVE_MONTH = 10;

    private const int START_BALANCE_CENTS = 412_517;

    private const int SEED = 20_261_128;

    /** The bank's descriptions are lines of this width, glued together. */
    private const int LINE_WIDTH = 33;

    private const array GROCERS = [
        ['ALBERT HEIJN 1432', 6], ['JUMBO BINNENSTAD', 3], ['LIDL 0417', 2], ['PICNIC', 1],
    ];

    private const array NO_RULE_FOR = [
        'Bakkerij Zonnestraal', 'Fietsenmaker Spaak', 'Bloemenkraam De Zonnebloem',
        'Boekhandel Het Ezelsoor', 'Kaasboer Van Ons',
    ];

    /** @var list<array{date: CarbonImmutable, cents: int, description: string}> */
    private array $lines = [];

    private Randomizer $random;

    private CarbonImmutable $first;

    private CarbonImmutable $until;

    private int $reference = 0;

    /**
     * The first day of the 18 months that end on $until.
     */
    public static function firstDay(CarbonImmutable $until): CarbonImmutable
    {
        return $until->startOfDay()->startOfMonth()->subMonthsNoOverflow(self::MONTHS - 1);
    }

    /**
     * The day the household's rent moves to the new home.
     */
    public static function movedOn(CarbonImmutable $until): CarbonImmutable
    {
        return self::firstDay($until)->addMonthsNoOverflow(self::MOVE_MONTH);
    }

    /**
     * @return non-empty-list<BankRow> oldest first, with running balances
     */
    public function rows(CarbonImmutable $until): array
    {
        $this->lines = [];
        $this->reference = 0;
        $this->random = new Randomizer(new Mt19937(self::SEED));
        $this->until = $until->startOfDay();
        $this->first = self::firstDay($until);

        $this->pay();

        for ($month = 0; $month < self::MONTHS; $month++) {
            $this->fixedCosts($month);
        }

        $this->theMove();
        $this->nowAndThen();

        for ($day = $this->first; $day->lte($this->until); $day = $day->addDay()) {
            $this->daily($day);
        }

        // Stable: PHP's sort keeps lines of one day in the order they were added.
        usort($this->lines, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        $rows = [];
        $balance = self::START_BALANCE_CENTS;

        foreach ($this->lines as $line) {
            $rows[] = new BankRow(
                accountNumber: self::ACCOUNT_NUMBER,
                currency: 'EUR',
                bookedOn: $line['date'],
                valueDate: $line['date'],
                startBalanceCents: $balance,
                endBalanceCents: $balance += $line['cents'],
                amountCents: $line['cents'],
                description: $line['description'],
            );
        }

        assert($rows !== []);

        return $rows;
    }

    /**
     * Pay comes every four weeks: 13 times a year, not 12.
     */
    private function pay(): void
    {
        $period = 0;

        for ($day = $this->first->addDays(2); $day->lte($this->until); $day = $day->addDays(28)) {
            $period++;
            $this->transfer($day, $period > 13 ? 305_000 : 295_000, self::EMPLOYER, sprintf('SALARIS PERIODE %02d', ($period - 1) % 13 + 1));
        }
    }

    private function fixedCosts(int $month): void
    {
        $moved = $month >= self::MOVE_MONTH;
        $label = $this->day($month, 1)->format('Y-m');

        $this->transfer($this->day($month, 1), $moved ? -132_500 : -115_000, $moved ? self::NEW_LANDLORD : self::OLD_LANDLORD, "Huur {$label}");
        $this->line($this->day($month, 2), -370, 'ABN AMRO Bank N.V. Basispakket 3,70');
        $this->directDebit($this->day($month, 3), -1_840, 'Inboedelverzekering Het Anker', "Premie {$label}");
        $this->directDebit($this->day($month, 5), -1_399, 'NETFLIX INTERNATIONAL B.V.', 'Netflix Monthly Subscription');
        $this->directDebit($this->day($month, 8), -4_500, 'Odido Netherlands B.V.', "Internet thuis {$label}");
        $this->ideal($this->day($month, 10), -$this->random->getInt(3_400, 4_100), 'zooplus SE', 'Bestelling '.(700_000 + $month * 137));
        $this->directDebit($this->day($month, 12), -2_350, 'Waternet', "Voorschot {$label}");
        $this->directDebit($this->day($month, 14), -1_199, 'Spotify AB', 'Spotify Premium');
        $this->directDebit($this->day($month, 18), -2_200, 'KPN B.V.', "Mobiel {$label}");
        $this->ideal($this->day($month, 21), -$this->random->getInt(4_000, 9_500), 'NS GROEP IZ NS REIZIGERS', "Reizen op rekening {$label}");
        $this->directDebit($this->day($month, 24), $moved ? -14_200 : -12_800, 'Vattenfall Klantenservice N.V.', "Termijnbedrag {$label}");
        $this->directDebit($this->day($month, 26), $month >= 8 ? -15_690 : -14_875, 'Zilveren Kruis Zorgverzekeringen', "Premie {$label}");
        $this->transfer($this->day($month, 27), -20_000, 'R. Voorbeeld', 'Naar spaarrekening');

        if ($month % 2 === 0) {
            $this->directDebit($this->day($month, 28), -6_150, 'Gemeente Utrecht', "Gemeentelijke belastingen {$label}");
        }
    }

    /**
     * A deposit before the move, movers and furniture after it.
     */
    private function theMove(): void
    {
        $before = self::MOVE_MONTH - 1;
        $month = self::MOVE_MONTH;

        $this->transfer($this->day($before, 19), 200_000, 'R. Voorbeeld', 'Van spaarrekening');
        $this->transfer($this->day($before, 20), -265_000, self::NEW_LANDLORD, 'Borg Lindenhof 12');

        $this->transfer($this->day($month, 3), -64_000, self::MOVERS, 'Factuur 2041 verhuizing');
        $this->card($this->day($month, 4), -38_900, 'IKEA UTRECHT', 'UTRECHT');
        $this->card($this->day($month, 6), -8_730, 'HORNBACH NIEUWEGEIN', 'NIEUWEGEIN');
        $this->ideal($this->day($month, 7), -54_900, 'Coolblue B.V.', 'Bestelling 48213377');
        $this->card($this->day($month, 9), -21_450, 'IKEA UTRECHT', 'UTRECHT');
        $this->card($this->day($month, 13), -4_615, 'GAMMA UTRECHT', 'UTRECHT');
        $this->card($this->day($month, 22), -12_995, 'IKEA UTRECHT', 'UTRECHT');
    }

    private function nowAndThen(): void
    {
        $this->card($this->day(4, 11), -8_950, 'Dierenartsenpraktijk De Linde', 'UTRECHT');
        $this->ideal($this->day(5, 9), -7_495, 'Zalando Payments GmbH', 'Bestelling 10104455871');
        $this->ideal($this->day(5, 17), 4_995, 'Zalando Payments GmbH', 'Retour bestelling 10104455871');
        $this->transfer($this->day(6, 16), 41_200, 'Belastingdienst', 'Teruggaaf inkomstenbelasting');
        $this->transfer($this->day(7, 23), -6_800, 'Tandartspraktijk Molenwijk', 'Factuur 5512 controle');
        $this->ideal($this->day(13, 6), -18_640, 'Transavia Airlines C.V.', 'Boeking QX7T2M');
        $this->ideal($this->day(13, 7), -31_200, 'Booking.com B.V.', 'Reservering 4471 0932');
        $this->transfer($this->day(15, 20), -7_250, 'Tandartspraktijk Molenwijk', 'Factuur 6230 controle');
    }

    /**
     * The small things: what happens on a day is drawn from the seeded
     * generator, always in the same order.
     */
    private function daily(CarbonImmutable $day): void
    {
        if ($this->chance(380)) {
            $this->card($day, -$this->random->getInt(650, 7_800), $this->grocer(), 'UTRECHT');
        }

        if ($this->chance(70)) {
            $this->chance(600)
                ? $this->ideal($day, -$this->random->getInt(1_600, 4_200), 'Thuisbezorgd.nl', 'Bestelling '.$this->random->getInt(100_000, 999_999))
                : $this->card($day, -$this->random->getInt(2_400, 7_600), 'Restaurant Het Loket', 'UTRECHT');
        }

        if ($this->chance(50)) {
            $this->card($day, -$this->random->getInt(400, 2_800), $this->chance(650) ? 'Kruidvat 7421' : 'ETOS 512', 'UTRECHT');
        }

        if ($this->chance(35)) {
            $this->chance(550)
                ? $this->ideal($day, -$this->random->getInt(1_500, 9_000), 'bol.com b.v.', 'Bestelling '.$this->random->getInt(1_000_000, 9_999_999))
                : $this->card($day, -$this->random->getInt(600, 4_500), 'HEMA EV112', 'UTRECHT');
        }

        if ($this->chance(40)) {
            $shop = self::NO_RULE_FOR[$this->random->getInt(0, count(self::NO_RULE_FOR) - 1)];
            $this->card($day, -$this->random->getInt(300, 4_500), $shop, 'UTRECHT');
        }

        if ($this->chance(30)) {
            $cents = $this->random->getInt(500, 3_500);
            $this->ideal($day, $this->chance(250) ? $cents : -$cents, 'AAB INZ TIKKIE', 'Tikkie ID '.$this->random->getInt(100_000_000, 999_999_999));
        }

        if ($this->chance(20)) {
            $this->card($day, -$this->random->getInt(1, 4) * 2_000, 'Geldmaat Stationsplein', 'UTRECHT', 'GEA');
        }

        if ($this->chance(12)) {
            $this->card($day, -$this->random->getInt(350, 2_600), 'Apotheek De Brug', 'UTRECHT');
        }
    }

    private function grocer(): string
    {
        $pick = $this->random->getInt(1, (int) array_sum(array_column(self::GROCERS, 1)));

        foreach (self::GROCERS as [$name, $weight]) {
            if (($pick -= $weight) <= 0) {
                return $name;
            }
        }

        return self::GROCERS[0][0];
    }

    /**
     * True $perThousand times in a thousand.
     */
    private function chance(int $perThousand): bool
    {
        return $this->random->getInt(1, 1000) <= $perThousand;
    }

    private function day(int $month, int $day): CarbonImmutable
    {
        return $this->first->addMonthsNoOverflow($month)->setDay($day);
    }

    /** Layout 1: slash-separated fields. */
    private function ideal(CarbonImmutable $date, int $cents, string $name, string $note): void
    {
        $reference = $date->format('d-m-Y').' 10:00 '.sprintf('%04d', ++$this->reference);

        $this->line($date, $cents, "/TRTP/iDEAL/IBAN/NL00DEMO0123456789/BIC/DEMONL2A/NAME/{$name}/REMI/{$note}/EREF/{$reference}");
    }

    /** Layout 2: labels in fixed-width lines. */
    private function transfer(CarbonImmutable $date, int $cents, string $name, string $note): void
    {
        $this->line($date, $cents, self::fixed('SEPA Overboeking', 'IBAN: NL00DEMO0123456789', 'BIC: DEMONL2A', "Naam: {$name}", "Omschrijving: {$note}"));
    }

    /** Layout 2 again: a direct debit, with a creditor and a mandate. */
    private function directDebit(CarbonImmutable $date, int $cents, string $name, string $note): void
    {
        $this->line($date, $cents, self::fixed('SEPA Incasso algemeen doorlopend', 'Incassant: NL00ZZZ000000000000', "Naam: {$name}", 'Machtiging: M-0001', "Omschrijving: {$note}", 'IBAN: NL00DEMO0123456789'));
    }

    /** Layout 3: a card payment in a shop, or cash from a machine (GEA). */
    private function card(CarbonImmutable $date, int $cents, string $shop, string $place, string $kind = 'BEA'): void
    {
        $this->line($date, $cents, self::fixed("{$kind}, Betaalpas", "{$shop},PAS123", 'NR:DEMO01, '.$date->format('d.m.y').'/12.34', $place));
    }

    /**
     * Keeps a line when its day is inside the 18 months.
     */
    private function line(CarbonImmutable $date, int $cents, string $description): void
    {
        if ($date->gte($this->first) && $date->lte($this->until)) {
            $this->lines[] = ['date' => $date, 'cents' => $cents, 'description' => $description];
        }
    }

    private static function fixed(string ...$lines): string
    {
        return rtrim(implode('', array_map(
            fn (string $line): string => str_pad($line, (int) (ceil(max(strlen($line), 1) / self::LINE_WIDTH) * self::LINE_WIDTH)),
            $lines,
        )));
    }
}
