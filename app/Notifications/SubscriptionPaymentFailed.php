<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tell the owner a renewal couldn't be charged, and how long they have to fix it.
 */
class SubscriptionPaymentFailed extends Notification implements ShouldQueue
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
        $card = $this->subscription->cardLabel();

        return (new MailMessage)
            ->error()
            ->subject(__('We couldn’t take payment for :business', ['business' => $business->name]))
            ->greeting(__('Your payment didn’t go through'))
            ->line($card
                ? __('We tried to charge your :card for the :plan plan, but the payment failed.', ['card' => $card, 'plan' => $this->subscription->plan?->label()])
                : __('We tried to charge your card for the :plan plan, but the payment failed.', ['plan' => $this->subscription->plan?->label()]))
            ->line(__(':business keeps full access until :date while we try again. Update your card or pay with another one to avoid any interruption.', [
                'business' => $business->name,
                'date' => Subscription::formatDate($this->subscription->grace_ends_at),
            ]))
            ->action(__('Update payment'), route('businesses.billing', $business));
    }
}
