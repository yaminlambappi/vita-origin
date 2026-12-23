<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactRequest;
use App\Mail\ContactEnquiryAcknowledgementMail;
use App\Mail\ContactEnquiryReceivedMail;
use App\Models\ContactEnquiry;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StudioSetting;
use App\Services\CustomerMailer;
use App\Settings\GeneralSettings;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ContactController extends Controller
{
    public function show()
    {
        $copy = StudioSetting::publicCopy();
        $services = Service::published()->orderBy('sort_order')->get();
        $requested = request('product', request('service'));
        if (! is_string($requested)) {
            $requested = null;
        }
        $prefilledService = old('service_name');
        if (! filled($prefilledService) && filled($requested)) {
            $prefilledService = ctype_digit((string) $requested)
                ? $services->firstWhere('id', (int) $requested)?->name
                : $services->firstWhere('slug', $requested)?->name;
        }
        $seo = Seo::make($copy['contact_seo_title'], $copy['contact_seo_description'])
            ->canonical(route('storefront.contact'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Contact', route('storefront.contact')]])
            ->webpage()
            ->schema([
                '@type' => 'ContactPage',
                'name' => $copy['contact_seo_title'],
                'description' => $copy['contact_seo_description'],
                'url' => route('storefront.contact'),
            ]);

        return view('storefront.contact', [
            'seo' => $seo,
            'types' => ContactEnquiry::TYPES,
            'formToken' => encrypt((string) time()),
            'services' => $services,
            'prefilledService' => $prefilledService,
            'sourcePage' => is_string(request('from')) ? Str::limit(request('from'), 300, '') : null,
        ]);
    }

    public function store(ContactRequest $request, CustomerMailer $mailer, GeneralSettings $settings): RedirectResponse
    {
        $success = redirect()->route('storefront.contact')->with('status', StudioSetting::publicCopy()['contact_received']);

        // Pretend success to bots so they get no signal.
        if ($request->looksAutomated()) {
            return $success;
        }

        $email = Customer::normalizeEmail($request->input('email'));
        $spam = $request->looksLikeSpam();

        $enquiry = ContactEnquiry::create([
            'customer_id' => Customer::where('email', $email)->value('id'),
            'name' => $request->input('name'),
            'email' => $email,
            'type' => $request->input('type'),
            'subject' => $request->input('subject'),
            'order_reference' => $request->input('order_reference'),
            'phone' => $request->input('phone'),
            'service_name' => $request->input('service_name'),
            'budget' => $request->input('budget'),
            'source_page' => $request->input('source_page'),
            'message' => $request->input('message'),
            'status' => $spam ? 'spam' : 'new',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
        ]);

        if ($spam) {
            return $success;
        }

        try {
            $to = $settings->notificationAddress();
            if (! $to || str_ends_with(strtolower($to), '@example.com')) {
                $fallback = config('storefront_launch.project_inquiries_to');
                $to = is_string($fallback) && $fallback !== '' ? $fallback : $to;
            }
            if ($to) {
                Mail::to($to)->queue(new ContactEnquiryReceivedMail($enquiry));
            }
            $mailer->send($email, new ContactEnquiryAcknowledgementMail($enquiry), 'enquiry_acknowledgement', $enquiry->customer, $enquiry);
        } catch (\Throwable $e) {
            // The enquiry is saved and visible in the admin even if notifications fail.
            Log::error('Contact enquiry notifications failed', ['enquiry' => $enquiry->id, 'error' => $e->getMessage()]);
        }

        return $success;
    }
}
