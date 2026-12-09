<?php

namespace App\Notifications;

use App\Models\PracticeLinkRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email a business owner an accounting firm's request to keep their books.
 */
class PracticeLinkRequested extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Skip sending if the request was cancelled before the job ran.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public PracticeLinkRequest $linkRequest,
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
        $firm = $this->linkRequest->practice->name;
        $requester = $this->linkRequest->requester?->name;

        return (new MailMessage)
            ->subject(__(':firm wants to be your accounting firm on :app', ['firm' => $firm, 'app' => config('app.name')]))
            ->greeting(__('Hello'))
            ->line($requester
                ? __(':requester at :firm would like to keep the books for your business on :app.', ['requester' => $requester, 'firm' => $firm, 'app' => config('app.name')])
                : __(':firm would like to keep the books for your business on :app.', ['firm' => $firm, 'app' => config('app.name')]))
            ->line(__('If you accept, the firm’s staff can work in the business you choose as its accountant, and the firm’s plan pays for it. You can remove them at any time.'))
            ->action(__('Review the request'), route('link-requests.show', $this->token))
            ->line(__('This request expires on :date.', ['date' => $this->linkRequest->expires_at->translatedFormat('j F Y')]))
            ->line(__('If you don’t know this firm, you can ignore this email. Nothing changes unless you accept.'));
    }
}
