<?php

namespace App\Notifications;

use App\Models\BusinessInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email an invitation link to someone invited to join a business.
 */
class InvitedToBusiness extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Skip sending if the invitation was cancelled before the job ran.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public BusinessInvitation $invitation,
        #[\SensitiveParameter] public string $token,
    ) {}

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
        $business = $this->invitation->business->name;
        $inviter = $this->invitation->inviter?->name;
        $role = $this->invitation->role->label();

        return (new MailMessage)
            ->subject($inviter
                ? __(':inviter invited you to join :business', ['inviter' => $inviter, 'business' => $business])
                : __('You’re invited to join :business', ['business' => $business]))
            ->greeting(__('You’re invited'))
            ->line($inviter
                ? __(':inviter has invited you to join :business on :app as :role.', ['inviter' => $inviter, 'business' => $business, 'app' => config('app.name'), 'role' => $role])
                : __('You’ve been invited to join :business on :app as :role.', ['business' => $business, 'app' => config('app.name'), 'role' => $role]))
            ->action(__('Accept invitation'), route('invitations.show', $this->token))
            ->line(__('This invitation expires on :date.', ['date' => $this->invitation->expires_at->translatedFormat('j F Y')]))
            ->line(__('If you weren’t expecting this, you can ignore this email.'));
    }
}
