<?php

namespace App\Console\Commands;

use App\Services\Billing\ExpireLapsedSubscriptions;
use App\Services\Billing\ReconcileSubscriptions;
use App\Services\Billing\SendTrialReminders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:check')]
#[Description('Send trial reminders, catch up with Paystack and expire subscriptions that have run out')]
class CheckSubscriptionsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SendTrialReminders $sendTrialReminders, ReconcileSubscriptions $reconcileSubscriptions, ExpireLapsedSubscriptions $expireLapsedSubscriptions): int
    {
        $reminded = $sendTrialReminders->handle();
        $checked = $reconcileSubscriptions->handle();
        $expired = $expireLapsedSubscriptions->handle();

        $this->components->info(sprintf('Sent %d trial %s, checked %d with Paystack, expired %d.', $reminded, $reminded === 1 ? 'reminder' : 'reminders', $checked, $expired));

        return self::SUCCESS;
    }
}
