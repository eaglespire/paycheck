<?php

namespace App\Services\Statements;

use App\Exceptions\StatementUnreadable;

/**
 * Reads the rows off a bank statement PDF.
 *
 * Kept behind this contract so the AI provider can be changed without
 * touching the rest of StatementIQ. Tests bind a fake.
 */
interface StatementReader
{
    /**
     * Read a statement.
     *
     * @param  string  $pdf  The PDF file's bytes.
     *
     * @throws StatementUnreadable when the file can't be read for a reason the person can act on.
     */
    public function read(string $pdf): StatementReading;
}
