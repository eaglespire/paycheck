<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Services\Statements\ReadStatement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Read an uploaded bank statement in the background.
 *
 * A statement that simply can't be read (not a statement, too long) fails
 * straight away with a reason. Network errors and an overloaded AI service
 * are retried a few minutes apart before the statement is marked failed.
 */
class ReadBankStatement implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    /** Reading a long statement can take a few minutes. */
    public int $timeout = 600;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public Upload $upload)
    {
        $this->afterCommit();
    }

    /**
     * Never read the same statement twice at once.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->upload->ulid))->releaseAfter(60)->expireAfter($this->timeout + 60)];
    }

    public function handle(ReadStatement $readStatement): void
    {
        $readStatement->handle($this->upload);
    }

    /**
     * Give up after the last try, so the page doesn't say "Reading" forever.
     */
    public function failed(?Throwable $exception): void
    {
        app(ReadStatement::class)->markFailed(
            $this->upload,
            __('We couldn’t read this statement just now. Upload it again in a few minutes.'),
        );
    }
}
