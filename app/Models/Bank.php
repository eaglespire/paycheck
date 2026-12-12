<?php

namespace App\Models;

use Database\Factories\BankFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A bank from Paystack's list, synced by "php artisan banks:sync".
 *
 * Our own touches (short names, logos, popular banks) come from config/banks.php,
 * keyed by the Paystack slug.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $code
 * @property string $currency
 * @property int|null $paystack_id
 * @property bool $is_active
 * @property bool $supports_transfer
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['slug', 'name', 'code', 'currency', 'paystack_id', 'is_active', 'supports_transfer'])]
class Bank extends Model
{
    /** @use HasFactory<BankFactory> */
    use HasFactory;

    /**
     * Background colours for banks without a logo, picked by slug so each bank keeps its colour.
     *
     * @var list<string>
     */
    private const BADGE_COLOURS = [
        'bg-sky-600', 'bg-indigo-600', 'bg-violet-600', 'bg-rose-600', 'bg-amber-600',
        'bg-teal-600', 'bg-emerald-600', 'bg-orange-600', 'bg-cyan-700', 'bg-fuchsia-700',
    ];

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paystack_id' => 'integer',
            'is_active' => 'boolean',
            'supports_transfer' => 'boolean',
        ];
    }

    /**
     * Only include banks a business can choose when adding an account.
     *
     * @param  Builder<Bank>  $query
     */
    #[Scope]
    protected function selectable(Builder $query): void
    {
        $query->where('is_active', true)->whereNotIn('slug', config()->array('banks.hidden'));
    }

    /**
     * Get the selectable banks in picker order: popular banks first, then the rest A–Z.
     *
     * @return Collection<int, Bank>
     */
    public static function forPicker(): Collection
    {
        $popular = array_flip(config()->array('banks.popular'));

        return self::query()->selectable()->get()
            ->sortBy(fn (Bank $bank): array => [$popular[$bank->slug] ?? PHP_INT_MAX, mb_strtolower($bank->displayName())])
            ->values();
    }

    /**
     * Get the name to show people: our short name if we have one, otherwise Paystack's.
     */
    public function displayName(): string
    {
        return config()->string("banks.overrides.{$this->slug}.short_name", $this->name);
    }

    /**
     * Get the public URL of the bank's logo, or null when we don't have one.
     *
     * A file named after the slug in public/images/banks is used automatically;
     * an override's "logo" points a bank at another file.
     */
    public function logoUrl(): ?string
    {
        $logo = config("banks.overrides.{$this->slug}.logo", "{$this->slug}.png");

        return is_string($logo) && in_array($logo, self::logoFiles(), true)
            ? asset("images/banks/{$logo}")
            : null;
    }

    /**
     * Get the logo file names in public/images/banks, read once per request.
     *
     * @return list<string>
     */
    private static function logoFiles(): array
    {
        return once(fn (): array => array_map('basename', glob(public_path('images/banks/*.png')) ?: []));
    }

    /**
     * Get up to three letters to show when there is no logo, like "GT" or "UBA".
     */
    public function initials(): string
    {
        $name = $this->displayName();

        if (preg_match('/^[A-Z0-9]{2,3}$/', $name)) {
            return $name;
        }

        $words = preg_split('/[\s\-()]+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [$name];

        return mb_strtoupper(count($words) > 1
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($words[0], 0, 2));
    }

    /**
     * Get the background colour class for the initials badge.
     */
    public function badgeColour(): string
    {
        return self::BADGE_COLOURS[crc32($this->slug) % count(self::BADGE_COLOURS)];
    }

    /**
     * Determine whether the bank is pinned to the top of the picker.
     */
    public function isPopular(): bool
    {
        return in_array($this->slug, config()->array('banks.popular'), true);
    }

    /**
     * Determine whether StatementIQ can read this bank's PDF statements.
     *
     * Statements are read by AI, so any bank's layout works. Only naira
     * accounts for now: how USD amounts count toward turnover is undecided.
     */
    public function supportsStatementImport(): bool
    {
        return $this->currency === 'NGN';
    }

    /**
     * Determine whether Paystack can look up the name on an account at this bank.
     *
     * Lookups only work for naira accounts at banks that take transfers, so a
     * Zenith Bank (USD) account can't be checked.
     */
    public function supportsNameCheck(): bool
    {
        return $this->currency === 'NGN' && $this->supports_transfer;
    }

    /**
     * Get the business accounts held at this bank.
     *
     * @return HasMany<BankAccount, $this>
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }
}
