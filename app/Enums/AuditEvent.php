<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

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

    case StatementUploaded = 'statement.uploaded';
    case StatementRead = 'statement.read';
    case StatementReadFailed = 'statement.read_failed';
    case StatementDeleted = 'statement.deleted';

    case TransactionCorrected = 'transaction.corrected';
    case TransactionAdded = 'transaction.added';
    case TransactionDeleted = 'transaction.deleted';
    case TransferMatched = 'transaction.transfer_matched';
    case TransferUnmatched = 'transaction.transfer_unmatched';
    case YearEndPackExported = 'money.year_end_pack_exported';

    case CategoryAdded = 'category.added';
    case CategoryRenamed = 'category.renamed';
    case CategoryArchived = 'category.archived';
    case CategoryRestored = 'category.restored';
    case CategoryDeleted = 'category.deleted';
    case CategoryRuleAdded = 'category_rule.added';
    case CategoryRuleDeleted = 'category_rule.deleted';

    case ClientAdded = 'practice.client_added';
    case ClientRemoved = 'practice.client_removed';
    case PracticeLinked = 'practice.linked';
    case PracticeRemoved = 'practice.removed';
    case LinkRequestSent = 'practice.link_request_sent';
    case LinkRequestResent = 'practice.link_request_resent';
    case LinkRequestCancelled = 'practice.link_request_cancelled';
    case LinkRequestAccepted = 'practice.link_request_accepted';
    case LinkRequestDeclined = 'practice.link_request_declined';

    case SubscriptionStarted = 'subscription.started';
    case SubscriptionRenewed = 'subscription.renewed';
    case SubscriptionPaymentFailed = 'subscription.payment_failed';
    case SubscriptionPlanChangeScheduled = 'subscription.plan_change_scheduled';
    case SubscriptionPlanChanged = 'subscription.plan_changed';
    case SubscriptionCancelled = 'subscription.cancelled';
    case SubscriptionResumed = 'subscription.resumed';
    case SubscriptionExpired = 'subscription.expired';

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
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value($key)) === 1 ? CarbonImmutable::parse($value($key))->translatedFormat('j M Y') : $value($key);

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

            self::StatementUploaded => __(':actor uploaded a statement for :account', ['actor' => $actor, 'account' => $value('account')]),
            self::StatementRead => trans_choice(':count row was saved from a statement for :account|:count rows were saved from a statement for :account', (int) $value('rows'), ['account' => $value('account')]),
            self::StatementReadFailed => __('A statement for :account couldn’t be read', ['account' => $value('account')]),
            self::StatementDeleted => __(':actor deleted a statement for :account', ['actor' => $actor, 'account' => $value('account')]),

            self::TransactionCorrected => __(':actor corrected a row from :date on a statement for :account', ['actor' => $actor, 'date' => $date('date'), 'account' => $value('account')]),
            self::TransactionAdded => __(':actor added a :amount row from :date to a statement for :account', ['actor' => $actor, 'amount' => $value('amount'), 'date' => $date('date'), 'account' => $value('account')]),
            self::TransactionDeleted => __(':actor deleted a :amount row from :date on a statement for :account', ['actor' => $actor, 'amount' => $value('amount'), 'date' => $date('date'), 'account' => $value('account')]),
            self::TransferMatched => __(':actor confirmed that :amount from :from to :to on :date was money moved between own accounts', ['actor' => $actor, 'amount' => $value('amount'), 'from' => $value('from'), 'to' => $value('to'), 'date' => $date('date')]),
            self::TransferUnmatched => __(':actor said :amount from :from to :to on :date wasn’t money moved between own accounts', ['actor' => $actor, 'amount' => $value('amount'), 'from' => $value('from'), 'to' => $value('to'), 'date' => $date('date')]),
            self::YearEndPackExported => __(':actor downloaded the year-end pack for :year', ['actor' => $actor, 'year' => $value('label')]),

            self::CategoryAdded => __(':actor added the category “:name”', ['actor' => $actor, 'name' => $value('name')]),
            self::CategoryRenamed => __(':actor renamed the category “:from” to “:to”', ['actor' => $actor, 'from' => $value('from'), 'to' => $value('to')]),
            self::CategoryArchived => __(':actor archived the category “:name”', ['actor' => $actor, 'name' => $value('name')]),
            self::CategoryRestored => __(':actor brought back the category “:name”', ['actor' => $actor, 'name' => $value('name')]),
            self::CategoryDeleted => __(':actor deleted the category “:name”', ['actor' => $actor, 'name' => $value('name')]),
            self::CategoryRuleAdded => trans_choice(':actor filed rows containing “:phrase” under :category, starting with :count row|:actor filed rows containing “:phrase” under :category, starting with :count rows', (int) $value('rows'), ['actor' => $actor, 'phrase' => $value('phrase'), 'category' => $value('category')]),
            self::CategoryRuleDeleted => __(':actor stopped filing rows containing “:phrase” under :category', ['actor' => $actor, 'phrase' => $value('phrase'), 'category' => $value('category')]),

            self::ClientAdded => __(':actor added :client as a client', ['actor' => $actor, 'client' => $value('label')]),
            self::ClientRemoved => __(':actor stopped managing :client', ['actor' => $actor, 'client' => $value('label')]),
            self::PracticeLinked => __(':actor made :practice the accountant for this business', ['actor' => $actor, 'practice' => $value('label')]),
            self::PracticeRemoved => __(':actor removed :practice as the accountant', ['actor' => $actor, 'practice' => $value('label')]),
            self::LinkRequestSent => __(':actor asked :email to make this firm their accountant', ['actor' => $actor, 'email' => $value('email')]),
            self::LinkRequestResent => __(':actor resent the request to :email', ['actor' => $actor, 'email' => $value('email')]),
            self::LinkRequestCancelled => __(':actor cancelled the request to :email', ['actor' => $actor, 'email' => $value('email')]),
            self::LinkRequestAccepted => __(':actor accepted the request, so :client is now a client', ['actor' => $actor, 'client' => $value('label')]),
            self::LinkRequestDeclined => __(':actor declined the request sent to :email', ['actor' => $actor, 'email' => $value('email')]),

            self::SubscriptionStarted => __(':actor subscribed to the :plan plan for :amount a month', ['actor' => $actor, 'plan' => $value('plan'), 'amount' => $value('amount')]),
            self::SubscriptionRenewed => __('The :plan plan renewed for :amount', ['plan' => $value('plan'), 'amount' => $value('amount')]),
            self::SubscriptionPaymentFailed => __('A :amount payment for the :plan plan failed', ['plan' => $value('plan'), 'amount' => $value('amount')]),
            self::SubscriptionPlanChangeScheduled => __(':actor switched to the :plan plan from :date', ['actor' => $actor, 'plan' => $value('plan'), 'date' => $value('date')]),
            self::SubscriptionPlanChanged => __('The plan changed to :plan', ['plan' => $value('plan')]),
            self::SubscriptionCancelled => $value('via') === 'paystack'
                ? __('The subscription was cancelled on Paystack; it ends on :date', ['date' => $value('date')])
                : __(':actor cancelled the subscription; it ends on :date', ['actor' => $actor, 'date' => $value('date')]),
            self::SubscriptionResumed => __(':actor resumed the subscription', ['actor' => $actor]),
            self::SubscriptionExpired => __('The :what ended, so the business is now read-only', ['what' => $value('what')]),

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
            self::StatementUploaded, self::StatementRead, self::StatementReadFailed, self::StatementDeleted,
            self::TransactionCorrected, self::TransactionAdded, self::TransactionDeleted,
            self::TransferMatched, self::TransferUnmatched => 'document-text',
            self::YearEndPackExported => 'arrow-down-tray',
            self::CategoryAdded, self::CategoryRenamed, self::CategoryArchived, self::CategoryRestored, self::CategoryDeleted,
            self::CategoryRuleAdded, self::CategoryRuleDeleted => 'tag',
            self::ClientAdded, self::ClientRemoved, self::PracticeLinked, self::PracticeRemoved,
            self::LinkRequestAccepted, self::LinkRequestDeclined => 'briefcase',
            self::LinkRequestSent, self::LinkRequestResent, self::LinkRequestCancelled => 'envelope',
            self::SubscriptionStarted, self::SubscriptionRenewed, self::SubscriptionPaymentFailed, self::SubscriptionPlanChangeScheduled,
            self::SubscriptionPlanChanged, self::SubscriptionCancelled, self::SubscriptionResumed, self::SubscriptionExpired => 'banknotes',
            default => 'lock-closed',
        };
    }
}
