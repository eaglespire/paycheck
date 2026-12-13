<?php

namespace App\Services\Statements;

/**
 * What every reader asks the AI for, whichever provider reads the statement:
 * how to read a Nigerian bank statement, and the exact shape of the answer
 * that StatementReading understands.
 */
class ReadingInstructions
{
    /**
     * How to read a Nigerian bank statement.
     */
    public static function text(): string
    {
        return <<<'TEXT'
            You read Nigerian bank statements for a bookkeeping app. The rows you return are saved as the business's financial records, and the app checks them against the statement's running balance, so copy every figure exactly as printed. Never estimate, round or invent a value.

            If the document is not a bank account statement (for example an invoice, a receipt, a transfer screenshot or a blank page), set is_bank_statement to false and leave everything else empty.

            Otherwise:
            - Return every transaction row on every page, oldest first. Skip lines that aren't transactions: "balance brought forward", opening and closing balance lines, page totals, summaries and headers repeated on each page.
            - Write dates as YYYY-MM-DD. Nigerian statements write dates day first (05/03/2026 is 5 March 2026).
            - Write amounts as plain numbers with a dot for kobo and no commas, currency signs or letters, e.g. 12500.00. A balance that is overdrawn (shown as DR, in brackets or with a minus) is negative, e.g. -3000.50.
            - Each row has money_in (credit) or money_out (debit), never both; leave the other empty. balance is the running balance printed on that row, if there is one.
            - description is the full narration on one line, including text that wraps onto the next line. reference is the transaction reference or cheque number, if it has its own column.
            - currency is the account's currency code, e.g. NGN or USD.
            TEXT;
    }

    /**
     * The shape of the answer, enforced by the provider's structured output.
     * Every field is required and nothing extra is allowed, which both
     * providers need for strict mode; optional values may be null.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $optionalText = ['anyOf' => [['type' => 'string'], ['type' => 'null']]];

        return [
            'type' => 'object',
            'properties' => [
                'is_bank_statement' => ['type' => 'boolean'],
                'bank_name' => $optionalText,
                'account_name' => $optionalText,
                'account_number' => $optionalText,
                'currency' => $optionalText,
                'period_start' => $optionalText,
                'period_end' => $optionalText,
                'opening_balance' => $optionalText,
                'closing_balance' => $optionalText,
                'transactions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'date' => ['type' => 'string'],
                            'value_date' => $optionalText,
                            'description' => ['type' => 'string'],
                            'reference' => $optionalText,
                            'money_in' => $optionalText,
                            'money_out' => $optionalText,
                            'balance' => $optionalText,
                        ],
                        'required' => ['date', 'value_date', 'description', 'reference', 'money_in', 'money_out', 'balance'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => [
                'is_bank_statement', 'bank_name', 'account_name', 'account_number', 'currency',
                'period_start', 'period_end', 'opening_balance', 'closing_balance', 'transactions',
            ],
            'additionalProperties' => false,
        ];
    }
}
