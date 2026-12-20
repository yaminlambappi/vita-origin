<?php

namespace App\Jobs;

use App\Models\WebhookEvent;
use App\Services\Gumroad\GumroadApiException;
use App\Services\Gumroad\GumroadSaleProcessor;
use App\Services\Gumroad\InvalidWebhookException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Str;
use Throwable;

/**
 * Processes a stored Gumroad webhook event. Retries transient API failures with
 * backoff; permanently invalid events are marked and not retried.
 */
class ProcessGumroadWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public function __construct(public int $webhookEventId) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 1800, 3600];
    }

    /**
     * Serialise processing per sale so concurrent deliveries cannot race.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        $event = WebhookEvent::find($this->webhookEventId);

        return [(new WithoutOverlapping('gumroad-sale:' . ($event->external_id ?? $this->webhookEventId)))->releaseAfter(15)->expireAfter(120)];
    }

    public function handle(GumroadSaleProcessor $processor): void
    {
        $event = WebhookEvent::find($this->webhookEventId);

        if (! $event || $event->isFinal() || $event->status === WebhookEvent::STATUS_REJECTED) {
            return;
        }

        $event->increment('attempts');

        try {
            $processor->process($event);
        } catch (InvalidWebhookException $e) {
            $event->forceFill(['status' => WebhookEvent::STATUS_INVALID, 'error' => Str::limit($e->getMessage(), 1000)])->save();
        } catch (GumroadApiException $e) {
            $event->forceFill(['status' => WebhookEvent::STATUS_PENDING, 'error' => Str::limit($e->getMessage(), 1000)])->save();

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        WebhookEvent::whereKey($this->webhookEventId)
            ->whereNotIn('status', [WebhookEvent::STATUS_PROCESSED, WebhookEvent::STATUS_INVALID])
            ->update(['status' => WebhookEvent::STATUS_FAILED, 'error' => Str::limit($exception->getMessage(), 1000)]);
    }
}
