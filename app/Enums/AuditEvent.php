<?php

namespace App\Enums;

/**
 * Something worth recording in the audit log.
 *
 * Each event reads as a sentence about the person who did it. The values are
 * stored in the database, so never rename one; add a new event instead.
 */
enum AuditEvent: string
{
    case BusinessCreated = 'business.created';

    case InvitationSent = 'invitation.sent';
    case InvitationResent = 'invitation.resent';
    case InvitationCancelled = 'invitation.cancelled';
    case MemberJoined = 'member.joined';
    case MemberRoleChanged = 'member.role_changed';
    case MemberRemoved = 'member.removed';
    case MemberLeft = 'member.left';

    case BankAccountAdded = 'bank_account.added';
    case BankAccountRestored = 'bank_account.restored';
    case BankAccountRenamed = 'bank_account.renamed';
    case BankAccountRemoved = 'bank_account.removed';

    case UserRegistered = 'user.registered';
    case UserLoggedIn = 'user.logged_in';
    case UserLoggedOut = 'user.logged_out';
    case UserLoginFailed = 'user.login_failed';
    case UserPasswordReset = 'user.password_reset';
    case UserEmailVerified = 'user.email_verified';

    /**
     * Get the sentence shown in the activity list, like "Tunde added GTBank ··6789".
     *
     * @param  array<string, mixed>  $properties
     */
    public function describe(string $actor, array $properties): string
    {
        $value = fn (string $key): string => is_scalar($properties[$key] ?? null) ? (string) $properties[$key] : '';
        $role = fn (string $key): string => mb_strtolower(BusinessRole::tryFrom($value($key))?->label() ?? $value($key));

        return match ($this) {
            self::BusinessCreated => __(':actor created :business', ['actor' => $actor, 'business' => $value('label')]),

            self::InvitationSent => __(':actor invited :email as :role', ['actor' => $actor, 'email' => $value('email'), 'role' => $role('role')]),
            self::InvitationResent => __(':actor resent the invitation to :email', ['actor' => $actor, 'email' => $value('email')]),
            self::InvitationCancelled => __(':actor cancelled the invitation to :email', ['actor' => $actor, 'email' => $value('email')]),
            self::MemberJoined => __(':actor joined as :role', ['actor' => $actor, 'role' => $role('role')]),
            self::MemberRoleChanged => __(':actor changed :member’s role from :from to :to', ['actor' => $actor, 'member' => $value('label'), 'from' => $role('from'), 'to' => $role('to')]),
            self::MemberRemoved => __(':actor removed :member from the team', ['actor' => $actor, 'member' => $value('label')]),
            self::MemberLeft => __(':actor left the team', ['actor' => $actor]),

            self::BankAccountAdded => __(':actor added :account', ['actor' => $actor, 'account' => $value('label')]),
            self::BankAccountRestored => __(':actor added back :account', ['actor' => $actor, 'account' => $value('label')]),
            self::BankAccountRenamed => __(':actor renamed :account from “:from” to “:to”', ['actor' => $actor, 'account' => $value('label'), 'from' => $value('from'), 'to' => $value('to')]),
            self::BankAccountRemoved => __(':actor removed :account', ['actor' => $actor, 'account' => $value('label')]),

            self::UserRegistered => __(':actor created an account', ['actor' => $actor]),
            self::UserLoggedIn => __(':actor signed in', ['actor' => $actor]),
            self::UserLoggedOut => __(':actor signed out', ['actor' => $actor]),
            self::UserLoginFailed => __('Someone failed to sign in as :email', ['email' => $value('email')]),
            self::UserPasswordReset => __(':actor reset their password', ['actor' => $actor]),
            self::UserEmailVerified => __(':actor verified their email address', ['actor' => $actor]),
        };
    }

    /**
     * Get the icon shown beside the event in the activity list.
     */
    public function icon(): string
    {
        return match ($this) {
            self::BusinessCreated => 'building-office',
            self::InvitationSent, self::InvitationResent, self::InvitationCancelled => 'envelope',
            self::MemberJoined, self::MemberRoleChanged, self::MemberRemoved, self::MemberLeft => 'users',
            self::BankAccountAdded, self::BankAccountRestored, self::BankAccountRenamed, self::BankAccountRemoved => 'building-library',
            default => 'lock-closed',
        };
    }
}
