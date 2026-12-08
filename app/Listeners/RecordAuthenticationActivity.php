<?php

namespace App\Listeners;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;

/**
 * Record sign-ins and other changes to a person's own account in the audit log.
 *
 * These entries belong to no business. Laravel finds each handle method by
 * the event it type-hints.
 */
class RecordAuthenticationActivity
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handleRegistered(Registered $event): void
    {
        $this->recordForUser(AuditEvent::UserRegistered, $event->user);
    }

    /**
     * Also fires when a "remember me" cookie signs someone back in.
     */
    public function handleLogin(Login $event): void
    {
        $this->recordForUser(AuditEvent::UserLoggedIn, $event->user, ['remembered' => $event->remember]);
    }

    public function handleLogout(Logout $event): void
    {
        $this->recordForUser(AuditEvent::UserLoggedOut, $event->user);
    }

    /**
     * Keep only the email that was typed, never the password.
     */
    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->recordActivity->handle(
            AuditEvent::UserLoginFailed,
            subject: $event->user instanceof User ? $event->user : null,
            properties: ['email' => is_string($email) ? mb_strtolower(mb_substr($email, 0, 255)) : null],
            actor: null,
        );
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->recordForUser(AuditEvent::UserPasswordReset, $event->user);
    }

    public function handleVerified(Verified $event): void
    {
        $this->recordForUser(AuditEvent::UserEmailVerified, $event->user);
    }

    /**
     * Record an event the user did to their own account.
     *
     * @param  array<string, mixed>  $properties
     */
    private function recordForUser(AuditEvent $event, mixed $user, array $properties = []): void
    {
        if ($user instanceof User) {
            $this->recordActivity->handle($event, subject: $user, properties: $properties, actor: $user);
        }
    }
}
