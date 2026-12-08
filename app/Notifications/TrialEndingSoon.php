<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Remind the owner, a few days ahead, that their free trial is ending.
 */
class TrialEndingSoon extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $business = $this->subscription->business;
        $date = Subscription::formatDate($this->subscription->trial_ends_at);

        return (new MailMessage)
            ->subject(__('Your free trial for :business ends on :date', ['business' => $business->name, 'date' => $date]))
            ->greeting(__('Your trial ends soon'))
            ->line(__('The free trial for :business ends on :date.', ['business' => $business->name, 'date' => $date]))
            ->line(__('Choose a plan to keep adding statements, checking payments and sending invoices. If you don’t, you can still view and export everything you’ve added.'))
            ->action(__('Choose a plan'), route('businesses.billing', $business))
            ->line(__('If you choose a plan now, your first month starts when the trial ends, so you don’t lose any free days.'));
    }
}
