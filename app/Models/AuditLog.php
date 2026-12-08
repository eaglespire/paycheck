<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One entry in the audit log: who did what, to what, and when.
 *
 * Entries are append-only. They can't be edited or deleted through the model;
 * the only change ever made is clearing the IP address and browser details
 * after a year (see "php artisan audit:forget-request-details").
 *
 * Write entries with App\Services\Activity\RecordActivity.
 *
 * @property int $id
 * @property string $ulid
 * @property int|null $business_id
 * @property string|null $actor_type
 * @property int|null $actor_id
 * @property AuditEvent $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 * @property-read Business|null $business
 * @property-read Model|null $actor
 * @property-read Model|null $subject
 */
#[Fillable(['business_id', 'actor_type', 'actor_id', 'event', 'subject_type', 'subject_id', 'properties', 'ip_address', 'user_agent'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory, HasUlids;

    /**
     * Entries are never updated, so there is no updated_at column.
     */
    public const UPDATED_AT = null;

    /**
     * Refuse to change or delete an entry once it is written.
     */
    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Audit log entries cannot be changed.'));
        static::deleting(fn (): never => throw new LogicException('Audit log entries cannot be deleted.'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuditEvent::class,
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the columns that should receive a unique identifier.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /**
     * Get the sentence shown in the activity list, like "Tunde Bakare added GTBank ··6789".
     */
    public function description(): string
    {
        return $this->event->describe($this->actorName(), $this->properties ?? []);
    }

    /**
     * Get the name of whoever did it: a person, or "Paycheck" for automatic jobs.
     */
    public function actorName(): string
    {
        if ($this->actor_type === null) {
            return __('Paycheck');
        }

        $name = $this->actor?->getAttribute('name');

        return is_string($name) && $name !== '' ? $name : __('A former user');
    }

    /**
     * Get when it happened, in the timezone people see.
     */
    public function happenedAt(): Carbon
    {
        return Carbon::instance($this->created_at)->setTimezone(config()->string('app.display_timezone'));
    }

    /**
     * Get a short description of the browser, like "Chrome on macOS", or null
     * when it isn't known or has been cleared.
     */
    public function deviceSummary(): ?string
    {
        if ($this->user_agent === null) {
            return null;
        }

        $browser = match (true) {
            str_contains($this->user_agent, 'Edg/') => 'Edge',
            str_contains($this->user_agent, 'OPR/') => 'Opera',
            str_contains($this->user_agent, 'Firefox/') => 'Firefox',
            str_contains($this->user_agent, 'Chrome/') => 'Chrome',
            str_contains($this->user_agent, 'Safari/') => 'Safari',
            default => null,
        };

        $system = match (true) {
            str_contains($this->user_agent, 'iPhone'), str_contains($this->user_agent, 'iPad') => 'iOS',
            str_contains($this->user_agent, 'Android') => 'Android',
            str_contains($this->user_agent, 'Windows') => 'Windows',
            str_contains($this->user_agent, 'Mac OS X') => 'macOS',
            str_contains($this->user_agent, 'Linux') => 'Linux',
            default => null,
        };

        if ($browser !== null && $system !== null) {
            return __(':browser on :system', ['browser' => $browser, 'system' => $system]);
        }

        return $browser ?? $system;
    }

    /**
     * Get the business the entry belongs to. Empty for personal events like signing in.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }

    /**
     * Get the person who did it. Actors are always users, who are soft-deleted.
     *
     * @return MorphTo<Model, $this>
     */
    public function actor(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * Get the record it was done to. Entries keep a readable label in their
     * properties, so they still make sense if the record is gone.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
