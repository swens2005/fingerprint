<?php

namespace App\Import;

use RuntimeException;

/**
 * A file that can't be imported. The message is written for the person who
 * chose the file and never quotes a cell: a row number is enough to find
 * the problem, and cell contents don't belong in an error message.
 */
class UnreadableExport extends RuntimeException
{
    public static function notASpreadsheet(): self
    {
        return new self('This is not an Excel 97-2003 (.xls) file. Download the export from your bank again as XLS.');
    }

    public static function wrongColumns(): self
    {
        return new self('This file does not have the columns of an ABN AMRO export.');
    }

    public static function noRows(): self
    {
        return new self('This file has no transactions in it.');
    }

    public static function tooManyRows(int $limit): self
    {
        return new self("This file has more than {$limit} rows. Export a shorter period.");
    }

    public static function badRow(int $row, string $what): self
    {
        return new self("Row {$row} has {$what}. Nothing was imported.");
    }

    public static function severalAccounts(): self
    {
        return new self('This file holds more than one account. Export one account at a time.');
    }
}
