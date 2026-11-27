<?php

namespace App\Import\AbnAmro;

use App\Import\ParsedDescription;

/**
 * ABN AMRO writes a transaction's details into one text cell, in one of
 * three layouts:
 *
 *  1. Slash fields:  /TRTP/iDEAL/IBAN/.../NAME/Shop/REMI/Order 1/EREF/...
 *  2. SEPA labels:   SEPA Overboeking   IBAN: ...   Naam: ...   Omschrijving: ...
 *     in fixed-width lines glued together, so a long name can be cut by a
 *     stray space or run into the next label.
 *  3. Card payments: BEA, Betaalpas   Shop,PAS123   NR:..., 01.02.26/12.34 CITY
 *     (BEA in a shop, eCom online, GEA at a cash machine).
 *
 * Anything else is kept as it is, shortened.
 */
class DescriptionParser
{
    private const string SLASH_KEYS = 'TRTP|IBAN|BIC|NAME|REMI|EREF|CSID|MARF|ORDP|BENM|ISDT|PREF|RTRN|UDTR|UCRD|PURP';

    private const string SEPA_LABELS = 'IBAN|BIC|Naam|Omschrijving|Kenmerk|Machtiging|Incassant|Voor|Betalingskenm\.|Namens';

    public function parse(string $description): ParsedDescription
    {
        if (str_starts_with($description, '/TRTP/')) {
            return $this->slashFields($description);
        }

        if (str_starts_with($description, 'SEPA')) {
            return $this->sepaLabels($description);
        }

        if (preg_match('/^(BEA|eCom|GEA)[, ]\s*(.*?)\s{2,}(.*)$/s', $description, $match) === 1) {
            return $this->card($match[1], $match[3]);
        }

        return new ParsedDescription('OTHER', mb_substr($this->squash($description), 0, 40), '');
    }

    private function slashFields(string $description): ParsedDescription
    {
        $parts = preg_split('#/('.self::SLASH_KEYS.')/#', $description, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $fields = [];

        for ($i = 1; $i < count($parts) - 1; $i += 2) {
            $fields[$parts[$i]] = $parts[$i + 1];
        }

        return new ParsedDescription(
            $this->squash($fields['TRTP'] ?? 'TRTP'),
            $this->squash($fields['NAME'] ?? ''),
            $this->squash($fields['REMI'] ?? ''),
        );
    }

    private function sepaLabels(string $description): ParsedDescription
    {
        $parts = preg_split('/('.self::SEPA_LABELS.'):/', $description, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $fields = [];

        // The first of each label wins: a later "Naam:" belongs to a note.
        for ($i = 1; $i < count($parts) - 1; $i += 2) {
            $fields[$parts[$i]] ??= $this->squash($parts[$i + 1]);
        }

        return new ParsedDescription(
            $this->squash($parts[0] ?? ''),
            $fields['Naam'] ?? '',
            $fields['Omschrijving'] ?? '',
        );
    }

    /**
     * $rest is everything after the payment method: the shop, then the
     * card and terminal details, then the place.
     */
    private function card(string $kind, string $rest): ParsedDescription
    {
        $name = (preg_split('/,PAS\d+|\s{2,}NR:/', $rest) ?: [''])[0];
        $tail = $this->squash(substr($rest, strlen($name)));

        $words = $tail === '' ? [] : explode(' ', $tail);
        $place = $words === [] ? '' : $words[count($words) - 1];

        // A date, time or terminal number at the end is not a place.
        if (str_contains($place, '/') || str_contains($place, '.')) {
            $place = '';
        }

        return new ParsedDescription($kind, $this->squash($name), $place);
    }

    private function squash(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
