<?php

namespace App\Console\Commands;

use App\Services\Banks\SyncBanks;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('banks:sync')]
#[Description('Update the banks table from Paystack’s bank list')]
class SyncBanksCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SyncBanks $syncBanks): int
    {
        try {
            $result = $syncBanks->handle();
        } catch (Throwable $exception) {
            $this->components->error('Could not sync banks: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Synced %d banks from Paystack: %d added, %d updated, %d no longer listed.',
            $result['total'],
            $result['added'],
            $result['updated'],
            $result['deactivated'],
        ));

        return self::SUCCESS;
    }
}
