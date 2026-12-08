<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionPlan;
use App\Services\Billing\SyncPaystackPlans;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('billing:sync-plans')]
#[Description('Create a Paystack plan for each plan businesses can choose, at today’s price')]
class SyncPaystackPlansCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SyncPaystackPlans $syncPaystackPlans): int
    {
        try {
            $created = $syncPaystackPlans->handle();
        } catch (Throwable $exception) {
            $this->components->error('Could not create Paystack plans: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info($created === []
            ? 'Paystack already has every plan at today’s price.'
            : 'Created Paystack plans for: '.implode(', ', array_map(fn (SubscriptionPlan $plan): string => $plan->label(), $created)).'.');

        return self::SUCCESS;
    }
}
