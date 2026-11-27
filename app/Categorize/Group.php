<?php

namespace App\Categorize;

/**
 * What kind of money a category is. Income and transfers are kept apart
 * from spending in every report: a transfer to your own savings is neither
 * earned nor spent.
 */
enum Group: string
{
    case Income = 'income';
    case Transfers = 'transfers';
    case Bills = 'bills';
    case Food = 'food';
    case Debt = 'debt';
    case Extras = 'extras';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Income',
            self::Transfers => 'Transfers between own accounts',
            self::Bills => 'Bills',
            self::Food => 'Food',
            self::Debt => 'Debt',
            self::Extras => 'Extras',
        };
    }

    public function isSpending(): bool
    {
        return ! in_array($this, [self::Income, self::Transfers], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $group): array => ['value' => $group->value, 'label' => $group->label()], self::cases());
    }
}
