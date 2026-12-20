<?php

namespace App\Http\Controllers\Commerce;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessGumroadWebhook;
use App\Models\WebhookEvent;
use App\Services\Gumroad\GumroadClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class WebhookEventController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $events = WebhookEvent::query()
                ->when($request->status, fn ($q, $status) => $q->where('status', $status));

            return DataTables::eloquent($events)
                ->editColumn('external_id', fn (WebhookEvent $event) => '<a href="' . route('webhook-events.show', $event) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($event->external_id ?? '—') . '</a>')
                ->editColumn('status', fn (WebhookEvent $event) => $event->statusBadge() . ($event->duplicate_count ? ' <span class="badge badge-light">+' . $event->duplicate_count . ' dup</span>' : ''))
                ->editColumn('signature_status', fn (WebhookEvent $event) => e($event->signature_status))
                ->editColumn('created_at', fn (WebhookEvent $event) => $event->created_at?->format('d M Y H:i:s'))
                ->addColumn('action', fn (WebhookEvent $event) => '<a href="' . route('webhook-events.show', $event) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-eye"></i></a>')
                ->rawColumns(['external_id', 'status', 'action'])
                ->make(true);
        }

        return view('commerce.webhook-events.index', ['statuses' => WebhookEvent::STATUSES]);
    }

    public function show(WebhookEvent $webhookEvent, GumroadClient $client)
    {
        $payload = $webhookEvent->payload;
        if (isset($payload['license_key'])) {
            $payload['license_key'] = '•••• ' . mb_substr((string) $payload['license_key'], -4);
        }

        return view('commerce.webhook-events.show', [
            'event' => $webhookEvent->load('order'),
            'payload' => $payload,
            'canVerify' => $client->isConfigured(),
        ]);
    }

    #[PermissionAttr(description: 'Retry processing a webhook event')]
    public function retry(WebhookEvent $webhookEvent, GumroadClient $client): RedirectResponse
    {
        if ($webhookEvent->status === WebhookEvent::STATUS_PROCESSED) {
            flash()->info('This event was already processed.');

            return back();
        }

        if ($webhookEvent->status === WebhookEvent::STATUS_REJECTED && ! $client->isConfigured()) {
            flash()->error('Rejected events can only be retried when GUMROAD_ACCESS_TOKEN is set, so the sale can be verified through the Gumroad API.');

            return back();
        }

        if (blank($webhookEvent->external_id) || ! in_array($webhookEvent->resource_name, ['sale', 'refund', 'dispute', 'dispute_won'], true)) {
            flash()->error('This event cannot be processed.');

            return back();
        }

        $webhookEvent->forceFill(['status' => WebhookEvent::STATUS_PENDING, 'error' => null])->save();
        ProcessGumroadWebhook::dispatch($webhookEvent->id);

        flash()->success('Event queued for processing.');

        return back();
    }
}
