<?php

namespace Tests;

use App\Services\Categories\CategorySuggester;
use App\Services\Statements\StatementReader;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakeCategorySuggester;
use Tests\Fakes\FakeStatementReader;

abstract class TestCase extends BaseTestCase
{
    protected FakeStatementReader $statementReader;

    protected FakeCategorySuggester $categorySuggester;

    /**
     * Tests never talk to real services such as Paystack or the AI that reads
     * statements and suggests categories. Fake each call a test needs.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->statementReader = new FakeStatementReader;
        $this->app->instance(StatementReader::class, $this->statementReader);

        $this->categorySuggester = new FakeCategorySuggester;
        $this->app->instance(CategorySuggester::class, $this->categorySuggester);
    }
}
