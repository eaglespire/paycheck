<?php

namespace App\Services\Billing;

/**
 * The parts of a Paystack card authorization we keep: brand, last four digits,
 * expiry and the code for charging it again. Never the card number.
 */
final readonly class CardDetails
{
    public function __construct(
        public ?string $brand,
        public ?string $last4,
        public ?string $expires,
        public ?string $authorizationCode,
        public bool $reusable,
    ) {}

    /**
     * Read the "authorization" object from a Paystack transaction or invoice.
     */
    public static function fromAuthorization(mixed $authorization): self
    {
        $authorization = is_array($authorization) ? $authorization : [];
        $text = fn (string $key): ?string => is_scalar($authorization[$key] ?? null) && trim((string) $authorization[$key]) !== ''
            ? trim((string) $authorization[$key])
            : null;

        $last4 = $text('last4');
        $month = $text('exp_month');
        $year = $text('exp_year');

        return new self(
            brand: $text('brand') === null ? null : mb_substr(mb_strtolower((string) $text('brand')), 0, 30),
            last4: $last4 !== null && preg_match('/^\d{4}$/', $last4) === 1 ? $last4 : null,
            expires: $month !== null && $year !== null ? str_pad($month, 2, '0', STR_PAD_LEFT).'/'.$year : null,
            authorizationCode: $text('authorization_code'),
            reusable: filter_var($authorization['reusable'] ?? false, FILTER_VALIDATE_BOOLEAN) && $text('authorization_code') !== null,
        );
    }

    /**
     * Get the columns to save on a payment, or none when Paystack sent no card.
     *
     * @return array{card_brand?: string|null, card_last4?: string}
     */
    public function forPayment(): array
    {
        return $this->last4 === null ? [] : ['card_brand' => $this->brand, 'card_last4' => $this->last4];
    }

    /**
     * Get the columns to save on the subscription. The card is only kept when
     * Paystack lets us charge it again.
     *
     * @return array{card_brand?: string|null, card_last4?: string, card_expires?: string|null, paystack_authorization_code?: string}
     */
    public function forSubscription(): array
    {
        if (! $this->reusable || $this->last4 === null || $this->authorizationCode === null) {
            return [];
        }

        return [
            'card_brand' => $this->brand,
            'card_last4' => $this->last4,
            'card_expires' => $this->expires,
            'paystack_authorization_code' => $this->authorizationCode,
        ];
    }
}
