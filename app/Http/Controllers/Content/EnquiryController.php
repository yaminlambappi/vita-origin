<?php

namespace App\Http\Controllers\Content;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnquiryRequest;
use App\Mail\EnquiryReplyMail;
use App\Models\ContactEnquiry;
use App\Services\CustomerMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class EnquiryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $enquiries = ContactEnquiry::query()
                ->when($request->status, fn ($q, $status) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', 'spam'))
                ->when($request->type, fn ($q, $type) => $q->where('type', $type));

            return DataTables::eloquent($enquiries)
                ->editColumn('subject', fn (ContactEnquiry $enquiry) => '<a href="' . route('enquiries.show', $enquiry) . '" class="fw-bold text-gray-900 text-hover-primary">' . e(Str::limit($enquiry->subject, 70)) . '</a>'
                    . '<div class="text-muted fs-7">' . e($enquiry->name) . ' · ' . e($enquiry->email) . '</div>')
                ->editColumn('type', fn (ContactEnquiry $enquiry) => e(ContactEnquiry::TYPES[$enquiry->type] ?? $enquiry->type))
                ->editColumn('status', fn (ContactEnquiry $enquiry) => $enquiry->statusBadge())
                ->editColumn('created_at', fn (ContactEnquiry $enquiry) => $enquiry->created_at?->format('d M Y H:i'))
                ->addColumn('action', fn (ContactEnquiry $enquiry) => '<a href="' . route('enquiries.show', $enquiry) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-eye"></i></a>')
                ->filterColumn('subject', fn ($query, $keyword) => $query->where(fn ($q) => $q->where('subject', 'like', "%{$keyword}%")->orWhere('email', 'like', "%{$keyword}%")->orWhere('name', 'like', "%{$keyword}%")))
                ->rawColumns(['subject', 'status', 'action'])
                ->make(true);
        }

        return view('content.enquiries.index', ['statuses' => ContactEnquiry::STATUSES, 'types' => ContactEnquiry::TYPES]);
    }

    public function show(ContactEnquiry $enquiry)
    {
        $enquiry->load(['customer', 'replies.author:id,name']);

        if ($enquiry->status === 'new') {
            $enquiry->update(['status' => 'open']);
        }

        $history = ContactEnquiry::query()
            ->where('email', $enquiry->email)
            ->whereKeyNot($enquiry->id)
            ->latest()
            ->limit(20)
            ->get();

        return view('content.enquiries.show', compact('enquiry', 'history'));
    }

    #[PermissionAttr(description: 'Change an enquiry status')]
    public function update(EnquiryRequest $request, ContactEnquiry $enquiry): RedirectResponse
    {
        $enquiry->update($request->validated());
        flash()->success('Enquiry updated.');

        return back();
    }

    #[PermissionAttr(description: 'Reply to an enquiry by email')]
    public function reply(EnquiryRequest $request, ContactEnquiry $enquiry, CustomerMailer $mailer): RedirectResponse
    {
        $reply = DB::transaction(function () use ($request, $enquiry) {
            $reply = $enquiry->replies()->create(['user_id' => auth()->id(), 'body' => $request->validated('body')]);
            $enquiry->update([
                'status' => $request->validated('status') ?: 'resolved',
                'responded_at' => now(),
            ]);

            return $reply;
        });

        $mailer->send($enquiry->email, new EnquiryReplyMail($enquiry, $reply), 'enquiry_reply', $enquiry->customer, $enquiry);
        flash()->success('Reply queued for ' . $enquiry->email . '.');

        return back();
    }
}
