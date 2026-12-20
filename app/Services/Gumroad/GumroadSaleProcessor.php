<?php

namespace App\Services\Gumroad;

use App\Mail\AdminOrderNotificationMail;
use App\Models\Bundle;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebhookEvent;
use App\Services\Commerce\CheckoutUrl;
use App\Services\CustomerMailer;
use App\Settings\GeneralSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Turns verified Gumroad sales into Vita-Origin orders. Safe to run any number of
 * times for the same sale: orders are keyed by Gumroad sale ID and updated in place.
 */
class GumroadSaleProcessor
{
    private const STATUS_RANK = [
        Order::STATUS_PAID => 0,
        Order::STATUS_PARTIALLY_REFUNDED => 1,
        Order::STATUS_DISPUTED => 2,
        Order::STATUS_REFUNDED => 3,
        Order::STATUS_CHARGEBACK => 4,
    ];

    public function __construct(
        private readonly GumroadClient $client,
        private readonly CustomerMailer $mailer,
    ) {}

    /**
     * @throws InvalidWebhookException|GumroadApiException
     */
    public function process(WebhookEvent $event): Order
    {
        $ping = SaleData::fromPing($event->payload);
        $verification = $event->signature_status === PingSignature::VALID ? 'signature' : 'token';
        $sale = $ping;

        // Gumroad recommends treating a ping as a trigger and reading the sale back from the API.
        if ($this->client->isConfigured()) {
            $apiSale = $this->client->getSale($ping->saleId);

            if ($apiSale === null) {
                throw new InvalidWebhookException("Sale {$ping->saleId} was not found through the Gumroad API.");
            }

            $sale = SaleData::fromApi($apiSale, $ping->resource, $ping->isTest);
            $verification = 'api';
        }

        $order = $this->record($sale, $verification);

        $event->forceFill([
            'order_id' => $order->id,
            'status' => WebhookEvent::STATUS_PROCESSED,
            'processed_at' => now(),
            'error' => $order->needs_attention ? 'Recorded, but no Vita-Origin product is mapped to this Gumroad product.' : null,
        ])->save();

        return $order;
    }

    /**
     * Create or update the order for a sale. API-sourced data is authoritative;
     * ping-only data can move an order forward (e.g. to refunded) but never back.
     *
     * @throws InvalidWebhookException
     */
    public function record(SaleData $sale, string $verification): Order
    {
        $expectedSeller = config('services.gumroad.seller_id');
        if (filled($expectedSeller) && $sale->sellerId !== null && ! hash_equals((string) $expectedSeller, $sale->sellerId)) {
            throw new InvalidWebhookException('Sale belongs to a different Gumroad seller.');
        }

        if ($sale->email === '' || ! filter_var($sale->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidWebhookException('Sale has no valid buyer email address.');
        }

        try {
            [$order, $created, $previousStatus] = $this->persist($sale, $verification);
        } catch (UniqueConstraintViolationException) {
            // A concurrent delivery created the order first; apply this one as an update.
            [$order, $created, $previousStatus] = $this->persist($sale, $verification);
        }

        $this->afterRecorded($order, $created, $previousStatus);

        return $order;
    }

    /**
     * @return array{0: Order, 1: bool, 2: ?string}
     */
    private function persist(SaleData $sale, string $verification): array
    {
        return DB::transaction(function () use ($sale, $verification) {
            $order = Order::query()->where('gumroad_sale_id', $sale->saleId)->lockForUpdate()->first();
            $customer = $this->upsertCustomer($sale);
            $authoritative = $verification === 'api';

            if ($order === null) {
                [$product, $bundle] = $this->resolveMapping($sale);
                $status = $this->statusFor($sale, null, true);
                $discount = $this->findDiscount($sale->offerCode);

                $order = Order::create([
                    'reference' => Order::generateReference(),
                    'customer_id' => $customer->id,
                    'source' => 'gumroad',
                    'gumroad_sale_id' => $sale->saleId,
                    'gumroad_order_number' => $sale->orderNumber,
                    'gumroad_product_id' => $sale->productId,
                    'gumroad_product_permalink' => $sale->permalink,
                    'product_name' => $product->name ?? $bundle->name ?? $sale->productName,
                    'currency' => 'USD',
                    'listed_currency' => $sale->listedCurrency,
                    'amount_cents' => $sale->priceCents,
                    'gumroad_fee_cents' => $sale->feeCents,
                    'refunded_amount_cents' => $sale->refundedCents(),
                    'discount_id' => $discount?->id,
                    'discount_code' => $sale->offerCode ? Discount::normalizeCode($sale->offerCode) : null,
                    'status' => $status,
                    'is_test' => $sale->isTest,
                    'verification' => $verification,
                    'purchased_at' => $sale->purchasedAt,
                    'refunded_at' => in_array($status, [Order::STATUS_REFUNDED, Order::STATUS_PARTIALLY_REFUNDED], true) ? now() : null,
                    'disputed_at' => in_array($status, [Order::STATUS_DISPUTED, Order::STATUS_CHARGEBACK], true) ? now() : null,
                    'license_key' => $sale->licenseKey,
                    'ip_country' => $sale->ipCountry,
                    'referrer' => $sale->referrer,
                    'metadata' => ['quantity' => $sale->quantity, 'resource' => $sale->resource],
                    'needs_attention' => $product === null && $bundle === null,
                ]);

                $order->items()->create([
                    'product_id' => $product?->id,
                    'bundle_id' => $bundle?->id,
                    'gumroad_product_id' => $sale->productId,
                    'name' => $product->name ?? $bundle->name ?? $sale->productName,
                    'unit_price_cents' => intdiv($sale->priceCents, $sale->quantity),
                    'quantity' => $sale->quantity,
                ]);

                if ($discount) {
                    $usage = DiscountUsage::firstOrCreate(
                        ['discount_id' => $discount->id, 'order_id' => $order->id],
                        ['customer_id' => $customer->id]
                    );
                    if ($usage->wasRecentlyCreated) {
                        $discount->increment('used_count');
                    }
                }

                return [$order, true, null];
            }

            $previousStatus = $order->status;
            $status = $this->statusFor($sale, $order, $authoritative);
            $refunded = $authoritative ? max($sale->refundedCents(), $order->refunded_amount_cents) : max($order->refunded_amount_cents, $sale->refundedCents());

            if ($status === Order::STATUS_REFUNDED && $refunded === 0) {
                $refunded = $order->amount_cents;
            }

            $order->fill([
                'status' => $status,
                'refunded_amount_cents' => min($refunded, $order->amount_cents),
                'license_key' => $order->license_key ?: $sale->licenseKey,
                'verification' => $authoritative ? 'api' : $order->verification,
            ]);

            if (in_array($status, [Order::STATUS_REFUNDED, Order::STATUS_PARTIALLY_REFUNDED], true) && $order->refunded_at === null) {
                $order->refunded_at = now();
            }
            if (in_array($status, [Order::STATUS_DISPUTED, Order::STATUS_CHARGEBACK], true) && $order->disputed_at === null) {
                $order->disputed_at = now();
            }

            $order->save();

            return [$order, false, $previousStatus];
        });
    }

    private function statusFor(SaleData $sale, ?Order $existing, bool $authoritative): string
    {
        $computed = match (true) {
            $sale->chargedback => Order::STATUS_CHARGEBACK,
            $sale->disputed && ! $sale->disputeWon => Order::STATUS_DISPUTED,
            $sale->refunded && ! $sale->partiallyRefunded => Order::STATUS_REFUNDED,
            $sale->partiallyRefunded => Order::STATUS_PARTIALLY_REFUNDED,
            default => Order::STATUS_PAID,
        };

        if ($existing === null || $authoritative) {
            return $computed;
        }

        $current = $existing->status;

        if ($sale->resource === 'dispute_won') {
            return $current === Order::STATUS_DISPUTED ? Order::STATUS_PAID : $current;
        }

        return self::STATUS_RANK[$computed] > (self::STATUS_RANK[$current] ?? 0) ? $computed : $current;
    }

    private function upsertCustomer(SaleData $sale): Customer
    {
        $customer = Customer::firstOrCreate(
            ['email' => Customer::normalizeEmail($sale->email)],
            ['name' => $sale->fullName, 'status' => Customer::STATUS_ACTIVE]
        );

        $customer->fill([
            'name' => $customer->name ?: $sale->fullName,
            'gumroad_purchaser_id' => $customer->gumroad_purchaser_id ?: $sale->purchaserId,
            'can_contact' => $customer->can_contact || $sale->canContact,
            'last_purchase_at' => $customer->last_purchase_at && $customer->last_purchase_at->greaterThan($sale->purchasedAt)
                ? $customer->last_purchase_at
                : $sale->purchasedAt,
        ]);

        if ($customer->isDirty()) {
            $customer->save();
        }

        return $customer;
    }

    /**
     * @return array{0: ?Product, 1: ?Bundle}
     */
    private function resolveMapping(SaleData $sale): array
    {
        foreach ([Product::class, Bundle::class] as $index => $model) {
            if ($sale->productId && ($match = $model::query()->where('gumroad_product_id', $sale->productId)->first())) {
                return $index === 0 ? [$match, null] : [null, $match];
            }
        }

        if ($sale->permalink) {
            $like = '%/' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $sale->permalink) . '%';

            foreach ([Product::class, Bundle::class] as $index => $model) {
                $match = $model::query()->where('gumroad_url', 'like', $like)->get()
                    ->first(fn (Model $item) => CheckoutUrl::permalink($item->gumroad_url) === $sale->permalink);

                if ($match) {
                    return $index === 0 ? [$match, null] : [null, $match];
                }
            }
        }

        return [null, null];
    }

    private function findDiscount(?string $offerCode): ?Discount
    {
        $code = Discount::normalizeCode($offerCode);

        return $code === '' ? null : Discount::query()->where('code', $code)->first();
    }

    private function afterRecorded(Order $order, bool $created, ?string $previousStatus): void
    {
        if ($created && $order->grantsAccess() && $order->confirmation_sent_at === null) {
            $order->forceFill(['confirmation_sent_at' => now()])->save();
            $this->mailer->sendPurchaseConfirmation($order);
        }

        $event = match (true) {
            $created => 'new',
            $previousStatus !== null && $previousStatus !== $order->status => 'status',
            default => null,
        };

        if ($event === null) {
            return;
        }

        try {
            $to = app(GeneralSettings::class)->notificationAddress();
            if ($to) {
                Mail::to($to)->queue(new AdminOrderNotificationMail($order, $event, $previousStatus));
            }
        } catch (\Throwable $e) {
            Log::warning('Admin order notification could not be queued', ['order' => $order->reference, 'error' => $e->getMessage()]);
        }
    }
}
