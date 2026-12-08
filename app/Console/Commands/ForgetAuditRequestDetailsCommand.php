<?php

namespace App\Console\Commands;

use App\Services\Activity\ForgetOldRequestDetails;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('audit:forget-request-details')]
#[Description('Clear IP addresses and browser details from audit log entries older than a year')]
class ForgetAuditRequestDetailsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ForgetOldRequestDetails $forgetOldRequestDetails): int
    {
        $cleared = $forgetOldRequestDetails->handle();

        $this->components->info(sprintf('Cleared request details from %d audit log %s.', $cleared, $cleared === 1 ? 'entry' : 'entries'));

        return self::SUCCESS;
    }
}
