<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessGumroadWebhook;
use App\Models\WebhookEvent;
use App\Services\Gumroad\PingSignature;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

/**
 * Receives Gumroad pings and resource-subscription notifications.
 *
 * Authentication: the secret token in the URL is always required. When a ping
 * carries X-Gumroad-Signature it must verify; resource-subscription
 * notifications are unsigned by design. Processing then reads the sale back
 * from the Gumroad API when an access token is configured.
 */
class GumroadWebhookController extends Controller
{
    private const RESOURCES = ['sale', 'refund', 'dispute', 'dispute_won', 'cancellation', 'subscription_updated', 'subscription_ended', 'subscription_restarted'];

    private const ORDER_RESOURCES = ['sale', 'refund', 'dispute', 'dispute_won'];

    public function __invoke(Request $request, string $token): Response
    {
        $expected = (string) config('services.gumroad.webhook_token');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            abort(404);
        }

        $raw = $request->getContent();
        if (strlen($raw) > 65535) {
            return response('payload too large', 413);
        }

        $payload = $request->post();
        $signature = PingSignature::verify(
            $request->header('X-Gumroad-Signature'),
            $raw,
            config('services.gumroad.signing_secret'),
            (int) config('services.gumroad.signature_tolerance', 300),
        );

        $resource = in_array($payload['resource_name'] ?? 'sale', self::RESOURCES, true) ? ($payload['resource_name'] ?? 'sale') : 'unknown';
        $externalId = mb_substr(trim((string) ($payload['sale_id'] ?? $payload['subscription_id'] ?? '')), 0, 120);

        $status = match (true) {
            in_array($signature, [PingSignature::INVALID, PingSignature::STALE], true) => WebhookEvent::STATUS_REJECTED,
            $externalId === '' || $resource === 'unknown' => WebhookEvent::STATUS_INVALID,
            ! in_array($resource, self::ORDER_RESOURCES, true) => WebhookEvent::STATUS_IGNORED,
            default => WebhookEvent::STATUS_PENDING,
        };

        $error = match ($status) {
            WebhookEvent::STATUS_REJECTED => "Signature check failed ({$signature}). Not processed; verify via the API from the admin panel.",
            WebhookEvent::STATUS_INVALID => 'Missing sale_id or unsupported resource_name.',
            WebhookEvent::STATUS_IGNORED => 'Subscription events are not used for one-time digital products.',
            default => null,
        };

        $key = $externalId === ''
            ? hash('sha256', 'gumroad|invalid|' . $raw)
            : WebhookEvent::keyFor('gumroad', $resource, $externalId);

        $attributes = [
            'provider' => 'gumroad',
            'resource_name' => $resource,
            'external_id' => $externalId ?: null,
            'idempotency_key' => $key,
            'payload' => $this->sanitize($payload),
            'signature_status' => $signature === PingSignature::NOT_CONFIGURED ? PingSignature::ABSENT : $signature,
            'status' => $status,
            'error' => $error,
            'ip_address' => $request->ip(),
        ];

        try {
            $event = WebhookEvent::create($attributes);
        } catch (UniqueConstraintViolationException) {
            return $this->handleDuplicate($key, $attributes);
        }

        if ($event->status === WebhookEvent::STATUS_PENDING) {
            ProcessGumroadWebhook::dispatch($event->id);
        }

        return response('ok', 200);
    }

    /**
     * Gumroad delivers at least once. Duplicates are counted and only re-queued
     * when the original attempt did not complete.
     */
    private function handleDuplicate(string $key, array $attributes): Response
    {
        $event = WebhookEvent::where('idempotency_key', $key)->first();
        if (! $event) {
            return response('ok', 200);
        }

        $event->increment('duplicate_count');

        $retryable = $event->status === WebhookEvent::STATUS_FAILED
            || ($event->status === WebhookEvent::STATUS_REJECTED && $attributes['status'] === WebhookEvent::STATUS_PENDING);

        if ($retryable) {
            $event->forceFill([
                'payload' => $attributes['payload'],
                'signature_status' => $attributes['signature_status'],
                'status' => WebhookEvent::STATUS_PENDING,
                'error' => null,
            ])->save();

            ProcessGumroadWebhook::dispatch($event->id);
        }

        return response('duplicate', 200);
    }

    private function sanitize(array $payload): array
    {
        return Arr::except($payload, ['access_token']);
    }
}
