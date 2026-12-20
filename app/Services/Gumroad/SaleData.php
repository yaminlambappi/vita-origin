<?php

namespace App\Services\Gumroad;

use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Normalised view of a Gumroad sale, built from a ping payload or an API sale object.
 * Amounts are USD cents, as documented by Gumroad.
 */
final class SaleData
{
    public function __construct(
        public readonly string $saleId,
        public readonly string $resource,
        public readonly ?string $sellerId,
        public readonly ?string $productId,
        public readonly ?string $permalink,
        public readonly string $productName,
        public readonly string $email,
        public readonly ?string $fullName,
        public readonly ?string $purchaserId,
        public readonly int $priceCents,
        public readonly int $feeCents,
        public readonly ?string $listedCurrency,
        public readonly ?string $offerCode,
        public readonly bool $isTest,
        public readonly bool $refunded,
        public readonly bool $partiallyRefunded,
        public readonly bool $disputed,
        public readonly bool $disputeWon,
        public readonly bool $chargedback,
        public readonly ?string $licenseKey,
        public readonly ?string $ipCountry,
        public readonly ?string $referrer,
        public readonly ?string $orderNumber,
        public readonly int $quantity,
        public readonly bool $canContact,
        public readonly CarbonInterface $purchasedAt,
        public readonly ?int $refundableCents = null,
    ) {}

    /**
     * @throws InvalidWebhookException
     */
    public static function fromPing(array $payload): self
    {
        if (isset($payload['email']) && is_string($payload['email'])) {
            $payload['email'] = trim($payload['email']);
        }

        $validator = Validator::make($payload, [
            'sale_id' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'product_id' => ['nullable', 'string', 'max:100'],
            'product_permalink' => ['nullable', 'string', 'max:100'],
            'resource_name' => ['nullable', 'string', 'max:40'],
        ]);

        if ($validator->fails()) {
            throw new InvalidWebhookException('Invalid Gumroad payload: ' . implode(' ', $validator->errors()->all()));
        }

        if (blank($payload['product_id'] ?? null) && blank($payload['product_permalink'] ?? null) && blank($payload['permalink'] ?? null)) {
            throw new InvalidWebhookException('Invalid Gumroad payload: product_id or product_permalink is required.');
        }

        return new self(
            saleId: (string) $payload['sale_id'],
            resource: (string) ($payload['resource_name'] ?? 'sale'),
            sellerId: self::str($payload, 'seller_id'),
            productId: self::str($payload, 'product_id'),
            permalink: self::str($payload, 'product_permalink') ?? self::str($payload, 'permalink'),
            productName: self::str($payload, 'product_name') ?? 'Gumroad product',
            email: strtolower(trim((string) $payload['email'])),
            fullName: self::str($payload, 'full_name'),
            purchaserId: self::str($payload, 'purchaser_id'),
            priceCents: (int) ($payload['price'] ?? 0),
            feeCents: (int) ($payload['gumroad_fee'] ?? 0),
            listedCurrency: self::currency($payload['currency'] ?? null),
            offerCode: self::offerCode($payload['offer_code'] ?? null),
            isTest: self::bool($payload, 'test'),
            refunded: self::bool($payload, 'refunded') || ($payload['resource_name'] ?? null) === 'refund',
            partiallyRefunded: self::bool($payload, 'partially_refunded'),
            disputed: self::bool($payload, 'disputed') || ($payload['resource_name'] ?? null) === 'dispute',
            disputeWon: self::bool($payload, 'dispute_won') || ($payload['resource_name'] ?? null) === 'dispute_won',
            chargedback: self::bool($payload, 'chargebacked') || self::bool($payload, 'chargedback'),
            licenseKey: self::str($payload, 'license_key'),
            ipCountry: self::country($payload['ip_country'] ?? null),
            referrer: self::str($payload, 'referrer'),
            orderNumber: self::str($payload, 'order_number'),
            quantity: max(1, (int) ($payload['quantity'] ?? 1)),
            canContact: self::bool($payload, 'can_contact'),
            purchasedAt: self::date($payload['sale_timestamp'] ?? null),
        );
    }

    /**
     * Build from the API sale object (the source of truth), keeping the
     * resource name and test flag from the ping that triggered the lookup.
     */
    public static function fromApi(array $sale, string $resource = 'sale', bool $isTest = false): self
    {
        $currency = self::currency($sale['currency'] ?? null);
        $refundable = $sale['amount_refundable_in_currency'] ?? null;

        return new self(
            saleId: (string) $sale['id'],
            resource: $resource,
            sellerId: self::str($sale, 'seller_id'),
            productId: self::str($sale, 'product_id'),
            permalink: self::str($sale, 'product_permalink'),
            productName: self::str($sale, 'product_name') ?? 'Gumroad product',
            email: strtolower(trim((string) ($sale['email'] ?? $sale['purchase_email'] ?? ''))),
            fullName: self::str($sale, 'full_name'),
            purchaserId: self::str($sale, 'purchaser_id'),
            priceCents: (int) ($sale['price'] ?? 0),
            feeCents: (int) ($sale['gumroad_fee'] ?? 0),
            listedCurrency: $currency,
            offerCode: self::offerCode(Arr::get($sale, 'offer_code.code', $sale['offer_code'] ?? null)),
            isTest: $isTest,
            refunded: self::bool($sale, 'refunded'),
            partiallyRefunded: self::bool($sale, 'partially_refunded'),
            disputed: self::bool($sale, 'disputed'),
            disputeWon: self::bool($sale, 'dispute_won'),
            chargedback: self::bool($sale, 'chargedback'),
            licenseKey: self::str($sale, 'license_key'),
            ipCountry: self::country($sale['ip_country'] ?? null),
            referrer: self::str($sale, 'referrer'),
            orderNumber: isset($sale['order_id']) ? (string) $sale['order_id'] : null,
            quantity: max(1, (int) ($sale['quantity'] ?? 1)),
            canContact: self::bool($sale, 'can_contact'),
            purchasedAt: self::date($sale['created_at'] ?? null),
            refundableCents: ($currency === 'USD' && is_numeric($refundable)) ? (int) round(((float) $refundable) * 100) : null,
        );
    }

    /**
     * Refunded amount in USD cents, when it can be determined.
     */
    public function refundedCents(): int
    {
        if ($this->refunded && ! $this->partiallyRefunded) {
            return $this->priceCents;
        }

        if ($this->partiallyRefunded && $this->refundableCents !== null) {
            return max(0, $this->priceCents - $this->refundableCents);
        }

        return 0;
    }

    private static function str(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_scalar($value) && trim((string) $value) !== '' ? mb_substr(trim((string) $value), 0, 500) : null;
    }

    private static function bool(array $data, string $key): bool
    {
        return filter_var($data[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private static function currency(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-z]{3}$/i', $value) ? strtoupper($value) : null;
    }

    private static function country(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-z]{2}$/i', $value) ? strtoupper($value) : null;
    }

    private static function offerCode(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 50) : null;
    }

    private static function date(mixed $value): CarbonInterface
    {
        try {
            return $value ? Carbon::parse((string) $value) : now();
        } catch (\Throwable) {
            return now();
        }
    }
}
