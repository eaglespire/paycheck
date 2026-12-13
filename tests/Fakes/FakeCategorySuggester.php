<?php

namespace Tests\Fakes;

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;
use App\Services\Categories\CategorySuggester;
use Throwable;

/**
 * Stands in for the AI that suggests categories, so no test calls a paid
 * service. By default it suggests nothing. Tests set answers by
 * description, switch it off, or make it fail.
 */
class FakeCategorySuggester implements CategorySuggester
{
    /** @var array<string, string> Category name, by row description. */
    public array $answers = [];

    public bool $switchedOn = true;

    public ?Throwable $failure = null;

    /** @var list<list<array{description: string, direction: TransactionDirection, amount_kobo: int}>> The rows it was asked about, per call. */
    public array $calls = [];

    /**
     * Whether suggestions are switched on.
     */
    public function enabled(): bool
    {
        return $this->switchedOn;
    }

    /**
     * Suggest the answers set for these descriptions.
     *
     * @param  list<array{description: string, direction: TransactionDirection, amount_kobo: int}>  $rows
     * @param  list<array{name: string, kind: CategoryKind}>  $categories
     * @return array<int, string>
     */
    public function suggest(array $rows, array $categories): array
    {
        $this->calls[] = $rows;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        $suggestions = [];

        foreach ($rows as $index => $row) {
            if (isset($this->answers[$row['description']])) {
                $suggestions[$index] = $this->answers[$row['description']];
            }
        }

        return $suggestions;
    }
}
