<?php

namespace App\Http\Controllers\Content;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class NewsletterSubscriberController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $subscribers = NewsletterSubscriber::query()->when($request->status, fn ($q, $status) => $q->where('status', $status));

            return DataTables::eloquent($subscribers)
                ->editColumn('status', fn (NewsletterSubscriber $s) => '<span class="badge badge-light-' . ['subscribed' => 'success', 'pending' => 'warning', 'unsubscribed' => 'secondary'][$s->status] . '">' . e(NewsletterSubscriber::STATUSES[$s->status]) . '</span>')
                ->editColumn('created_at', fn (NewsletterSubscriber $s) => $s->created_at?->format('d M Y'))
                ->editColumn('confirmed_at', fn (NewsletterSubscriber $s) => $s->confirmed_at?->format('d M Y') ?? '—')
                ->addColumn('action', fn (NewsletterSubscriber $s) => '<form method="POST" action="' . route('newsletter-subscribers.destroy', $s) . '" onsubmit="return confirm(\'Permanently delete this subscriber?\')">'
                    . csrf_field() . method_field('DELETE') . '<button class="btn btn-light-danger btn-icon btn-sm" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form>')
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('content.newsletter.index', [
            'statuses' => NewsletterSubscriber::STATUSES,
            'counts' => NewsletterSubscriber::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    #[PermissionAttr(description: 'Export confirmed newsletter subscribers as CSV')]
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Email', 'Name', 'Confirmed at', 'Source']);

            NewsletterSubscriber::subscribed()->orderBy('id')->chunk(500, function ($subscribers) use ($out) {
                foreach ($subscribers as $subscriber) {
                    fputcsv($out, [$subscriber->email, $subscriber->name, $subscriber->confirmed_at?->toDateTimeString(), $subscriber->source]);
                }
            });

            fclose($out);
        }, 'vita-origin-subscribers-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(NewsletterSubscriber $newsletterSubscriber): RedirectResponse
    {
        $newsletterSubscriber->delete();
        flash()->success('Subscriber deleted.');

        return redirect()->route('newsletter-subscribers.index');
    }
}
