<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ProjectInquiryRequest;
use App\Mail\ProjectLeadAcknowledgementMail;
use App\Mail\ProjectLeadReceivedMail;
use App\Models\ProjectLead;
use App\Models\Service;
use App\Models\StudioSetting;
use App\Support\OfferCatalog;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ProjectInquiryController extends Controller
{
    public function show()
    {
        $copy = StudioSetting::publicCopy();
        $seo = Seo::make($copy['inquiry_title'], $copy['inquiry_lead'])
            ->canonical(route('storefront.inquiry'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Distributor enquiry', route('storefront.inquiry')]])
            ->webpage();

        $services = Service::published()->orderBy('sort_order')->get();

        return view('storefront.inquiry', [
            'assistantBrief' => Str::isUuid(request()->query('assistant')) ? Cache::get('assistant:draft:' . session()->getId() . ':' . request()->query('assistant'), '') : '',
            'seo' => $seo,
            'services' => $services,
            'packages' => OfferCatalog::packages(),
            'formToken' => encrypt((string) time()),
            'selectedServiceId' => $this->selectedServiceId($services),
            'sourcePage' => $this->sourcePage(),
        ]);
    }

    public function store(ProjectInquiryRequest $request): RedirectResponse
    {
        $success = redirect()->route('storefront.inquiry')->with('status', StudioSetting::publicCopy()['inquiry_received']);

        if ($request->looksAutomated()) {
            return $success;
        }

        $service = Service::published()->find($request->input('service_id'));
        $offerSlug = $request->validated('offer');
        $package = OfferCatalog::packages()[$offerSlug] ?? null;
        $spam = $request->looksLikeSpam();

        $lead = ProjectLead::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'company' => $request->input('company'),
            'source_page' => $request->input('source_page'),
            'service_id' => $service?->id,
            'service_name' => $service?->name,
            'description' => $request->input('description'),
            'budget' => $request->input('budget'),
            'timeline' => $request->input('timeline'),
            'offer_slug' => $offerSlug,
            'offer_name' => $package ? OfferCatalog::name($package) : null,
            'deadline' => $request->validated('deadline'),
            'reference_url' => $request->validated('reference_url'),
            'status' => $spam ? 'spam' : 'new',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
        ]);

        if ($spam) {
            return $success;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('dealership_applications')) {
            \App\Models\DealershipApplication::query()->create([
                'reference' => app(\App\Domain\Shared\DocumentNumberGenerator::class)->next('dealership_application', 'DLA'),
                'applicant_type' => str_contains(strtolower((string) $offerSlug), 'distributor') ? 'distributor' : 'dealer',
                'applicant_name' => $lead->name,
                'business_name' => $lead->company ?: ($lead->name . ' Trading'),
                'contact_number' => $lead->phone ?: 'N/A',
                'email' => strtolower($lead->email),
                'business_address' => $lead->description,
                'preferred_territory' => 'Bangladesh',
                'product_categories' => $service ? [$service->familySlug()] : ['water', 'electrolyte', 'juice'],
                'additional_info' => $lead->description,
                'status' => 'submitted',
            ]);
        }

        $messages = [
            [config('storefront_launch.project_inquiries_to'), new ProjectLeadReceivedMail($lead), true],
            [$lead->email, new ProjectLeadAcknowledgementMail, false],
        ];

        foreach ($messages as [$recipient, $message, $queued]) {
            try {
                if ($queued) {
                    Mail::to($recipient)->queue($message);
                } else {
                    Mail::to($recipient)->send($message);
                }
            } catch (\Throwable $e) {
                Log::error('Project inquiry email could not be queued', [
                    'lead' => $lead->id,
                    'mailable' => $message::class,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $success;
    }

    private function selectedServiceId($services): ?int
    {
        $old = old('service_id');
        if (filled($old)) {
            return (int) $old;
        }
        $requested = request('product', request('service'));
        if (! is_string($requested)) {
            $requested = null;
        }
        if (! filled($requested)) {
            return null;
        }
        if (ctype_digit((string) $requested)) {
            return (int) $requested;
        }

        return $services->firstWhere('slug', $requested)?->id;
    }

    private function sourcePage(): ?string
    {
        $from = request('from');
        if (is_string($from) && (str_starts_with($from, '/') || str_starts_with($from, url('/')))) {
            return Str::limit($from, 300, '');
        }
        $referer = request()->headers->get('referer');
        if (is_string($referer) && str_starts_with($referer, url('/'))) {
            return Str::limit(parse_url($referer, PHP_URL_PATH) ?: $referer, 300, '');
        }

        return null;
    }
}
