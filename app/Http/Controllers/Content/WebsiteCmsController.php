<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\CmsPageRevision;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StudioSetting;
use App\Services\Content\HomeHeroImages;
use App\Settings\GeneralSettings;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebsiteCmsController extends Controller
{
    private function latestHomeDraft(): ?CmsPageRevision
    {
        $latest = CmsPageRevision::query()->where('page_key', 'home')->latest('id')->first();

        return $latest?->status === 'draft' && $latest->created_by === auth()->id() ? $latest : null;
    }

    public function editHome(Request $request)
    {
        $studio = StudioSetting::publicSettings();
        $store = app(GeneralSettings::class);
        $seo = app(SeoSettings::class);
        $categories = ServiceCategory::query()->orderBy('sort_order')->get();
        $art = require base_path('client/vita-origin/design/chapters.php');
        $draft = $this->latestHomeDraft();
        $editingDraft = $draft && $request->boolean('draft');
        if ($editingDraft) {
            $studio->fill($draft->payload);
        }

        $heroImages = HomeHeroImages::resolve($studio->page_sections['home_hero_images'] ?? []);

        return view('content.cms.home', compact('heroImages', 'studio', 'store', 'seo', 'categories', 'art', 'draft', 'editingDraft'));
    }

    public function updateHome(Request $request, HomeHeroImages $heroImages): RedirectResponse
    {
        $data = $request->validate([
            ...HomeHeroImages::rules(),
            'draft_id' => ['sometimes', 'integer', 'min:1'],
            'hero_eyebrow' => ['nullable', 'string', 'max:160'],
            'hero_title' => ['required', 'string', 'max:255'],
            'hero_body' => ['required', 'string', 'max:2000'],
            'intro' => ['required', 'string', 'max:3000'],
            'cta_title' => ['required', 'string', 'max:255'],
            'cta_body' => ['required', 'string', 'max:2000'],
            'cta_label' => ['required', 'string', 'max:120'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'page_copy' => ['nullable', 'array'],
            'chapters' => ['nullable', 'array'],
            'origin_pillars' => ['nullable', 'array'],
            'publish_action' => ['nullable', 'in:draft,publish'],
            'filling_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'delivery_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'og_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $isDraft = ($data['publish_action'] ?? 'publish') === 'draft';

        try {
            DB::transaction(function () use ($request, $data, $isDraft, $heroImages) {
                $studio = StudioSetting::query()->lockForUpdate()->first() ?? new StudioSetting;
                $copy = array_replace($studio->page_copy ?? [], $data['page_copy'] ?? []);
                $sections = $studio->page_sections ?? [];
                $images = $sections['home_hero_images'] ?? [];
                if (isset($data['draft_id'])) {
                    $draft = $this->latestHomeDraft();
                    abort_unless($draft && $draft->id === (int) $data['draft_id'], 409, 'This draft has changed. Reload the home page editor.');
                    $images = $draft->payload['page_sections']['home_hero_images'] ?? $images;
                }
                $sections['home_hero_images'] = $heroImages->update($images, $data);

                if (! empty($data['chapters'])) {
                    $sections['home_chapters'] = $data['chapters'];
                }
                if (! empty($data['origin_pillars'])) {
                    $sections['origin_pillars'] = array_values($data['origin_pillars']);
                }

                if ($request->hasFile('filling_image')) {
                    $asset = $this->storeMediaAsset($request->file('filling_image'), 'page', 'Home Origin Illustration', $request->input('filling_image_alt'), ['page' => 'home']);
                    $copy['home_filling_image'] = $asset->url();
                }
                if ($request->hasFile('delivery_image')) {
                    $asset = $this->storeMediaAsset($request->file('delivery_image'), 'page', 'Home Delivery Illustration', $request->input('delivery_image_alt'), ['page' => 'home']);
                    $copy['home_delivery_image'] = $asset->url();
                }
                if ($request->hasFile('og_image')) {
                    $asset = $this->storeMediaAsset($request->file('og_image'), 'page', 'Home OG Image', $request->input('og_image_alt'), ['page' => 'home']);
                    $seoSettings = app(SeoSettings::class);
                    $seoSettings->og_image_path = $asset->path;
                    $seoSettings->save();
                }

                $payload = [
                    'hero_eyebrow' => $data['hero_eyebrow'] ?? $studio->hero_eyebrow,
                    'hero_title' => $data['hero_title'],
                    'hero_body' => $data['hero_body'],
                    'intro' => $data['intro'],
                    'cta_title' => $data['cta_title'],
                    'cta_body' => $data['cta_body'],
                    'cta_label' => $data['cta_label'],
                    'seo_title' => $data['seo_title'] ?? $studio->seo_title,
                    'seo_description' => $data['seo_description'] ?? $studio->seo_description,
                    'page_copy' => $copy,
                    'page_sections' => $sections,
                    'managed_by' => 'admin',
                ];

                if (! $isDraft) {
                    $studio->fill($payload)->save();
                }

                CmsPageRevision::query()->create([
                    'page_key' => 'home',
                    'payload' => $payload,
                    'status' => $isDraft ? 'draft' : 'published',
                    'created_by' => auth()->id(),
                    'published_at' => $isDraft ? null : now(),
                ]);
            });
        } catch (\Throwable $e) {
            $heroImages->discardUploads();
            throw $e;
        }

        $this->flushCaches();
        flash()->success($isDraft ? 'Home page draft saved.' : 'Home page published.');

        return $isDraft ? redirect()->route('cms.home.edit', ['draft' => 1]) : redirect()->route('cms.home.edit');
    }

    public function editAbout()
    {
        $page = Page::query()->firstOrCreate(
            ['slug' => 'about'],
            ['title' => 'About Vita-Origin', 'body' => 'Vita-Origin manufactures drinking water, electrolyte drinks and fruit juice.', 'is_published' => true, 'footer_group' => 'company']
        );
        $studio = StudioSetting::publicSettings();
        $revisions = CmsPageRevision::query()->where('page_key', 'about')->latest()->limit(10)->get();

        return view('content.cms.about', compact('page', 'studio', 'revisions'));
    }

    public function updateAbout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:320'],
            'body' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_published' => ['sometimes', 'boolean'],
            'sections' => ['nullable', 'array'],
            'quality_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'og_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $page = Page::query()->where('slug', 'about')->firstOrFail();
            $sections = array_replace($page->sections ?? [], $data['sections'] ?? []);

            if ($request->hasFile('quality_image')) {
                $asset = $this->storeMediaAsset($request->file('quality_image'), 'page', 'About Quality Illustration', $request->input('quality_image_alt'), ['page' => 'about']);
                $sections['quality_image_url'] = $asset->url();
            }
            if ($request->hasFile('og_image')) {
                $asset = $this->storeMediaAsset($request->file('og_image'), 'page', 'About OG Image', $request->input('og_image_alt'), ['page' => 'about']);
                $page->og_image_path = $asset->path;
            }

            $page->fill([
                'title' => $data['title'],
                'summary' => $data['summary'],
                'body' => $data['body'],
                'sections' => $sections,
                'meta_title' => $data['meta_title'],
                'meta_description' => $data['meta_description'],
                'is_published' => $request->boolean('is_published', true),
                'published_at' => now(),
                'updated_by' => auth()->id(),
                'managed_by' => 'admin',
            ])->save();

            CmsPageRevision::query()->create([
                'page_key' => 'about',
                'payload' => $page->only(['title', 'summary', 'body', 'sections', 'meta_title', 'meta_description']),
                'status' => 'published',
                'created_by' => auth()->id(),
                'published_at' => now(),
            ]);
        });

        $this->flushCaches();
        flash()->success('About page updated and published.');

        return back();
    }

    public function editProductsPage()
    {
        $studio = StudioSetting::publicSettings();
        $categories = ServiceCategory::query()->withCount('services')->orderBy('sort_order')->get();
        $services = Service::query()->with('category')->orderBy('sort_order')->get();

        return view('content.cms.products-page', compact('studio', 'categories', 'services'));
    }

    public function updateProductsPage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'page_copy' => ['required', 'array'],
            'categories' => ['nullable', 'array'],
            'directory_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $studio = StudioSetting::query()->firstOrFail();
            $copy = array_replace($studio->page_copy ?? [], $data['page_copy']);

            if ($request->hasFile('directory_image')) {
                $asset = $this->storeMediaAsset($request->file('directory_image'), 'page', 'Products Catalogue Banner', $request->input('directory_image_alt'), ['page' => 'products']);
                $copy['services_directory_image'] = $asset->url();
            }

            $studio->update(['page_copy' => $copy, 'managed_by' => 'admin']);

            foreach ($data['categories'] ?? [] as $catId => $catData) {
                ServiceCategory::query()->whereKey($catId)->update([
                    'name' => $catData['name'] ?? '',
                    'summary' => $catData['summary'] ?? null,
                    'sort_order' => (int) ($catData['sort_order'] ?? 0),
                    'is_published' => ! empty($catData['is_published']),
                    'managed_by' => 'admin',
                ]);
            }

            CmsPageRevision::query()->create([
                'page_key' => 'products',
                'payload' => ['page_copy' => $copy],
                'status' => 'published',
                'created_by' => auth()->id(),
                'published_at' => now(),
            ]);
        });

        $this->flushCaches();
        flash()->success('Products page and category sections updated.');

        return back();
    }

    public function editDealership()
    {
        $studio = StudioSetting::publicSettings();
        $services = Service::published()->orderBy('sort_order')->get();

        return view('content.cms.dealership', compact('studio', 'services'));
    }

    public function updateDealership(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'page_copy' => ['required', 'array'],
            'onboarding_steps' => ['nullable', 'array'],
        ]);

        $studio = StudioSetting::query()->firstOrFail();
        $copy = array_replace($studio->page_copy ?? [], $data['page_copy']);
        $sections = $studio->page_sections ?? [];
        if (isset($data['onboarding_steps'])) {
            $sections['dealership_onboarding'] = array_values($data['onboarding_steps']);
        }
        $studio->update(['page_copy' => $copy, 'page_sections' => $sections, 'managed_by' => 'admin']);

        CmsPageRevision::query()->create([
            'page_key' => 'dealership',
            'payload' => ['page_copy' => $copy, 'onboarding_steps' => $sections['dealership_onboarding'] ?? []],
            'status' => 'published',
            'created_by' => auth()->id(),
            'published_at' => now(),
        ]);

        $this->flushCaches();
        flash()->success('Dealership page content updated.');

        return back();
    }

    public function editContact()
    {
        $studio = StudioSetting::publicSettings();
        $general = app(GeneralSettings::class);

        return view('content.cms.contact', compact('studio', 'general'));
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'page_copy' => ['required', 'array'],
            'contact_email' => ['nullable', 'email'],
            'support_email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:300'],
            'support_hours' => ['nullable', 'string', 'max:150'],
        ]);

        $studio = StudioSetting::query()->firstOrFail();
        $copy = array_replace($studio->page_copy ?? [], $data['page_copy']);
        $studio->update(['page_copy' => $copy, 'managed_by' => 'admin']);

        $general = app(GeneralSettings::class);
        foreach (['contact_email', 'support_email', 'phone', 'whatsapp_number', 'address', 'support_hours'] as $field) {
            if (array_key_exists($field, $data)) {
                $general->{$field} = $data[$field];
            }
        }
        $general->save();

        CmsPageRevision::query()->create([
            'page_key' => 'contact',
            'payload' => $data,
            'status' => 'published',
            'created_by' => auth()->id(),
            'published_at' => now(),
        ]);

        $this->flushCaches();
        flash()->success('Contact page and support channels updated.');

        return back();
    }

    public function editNavigation()
    {
        $studio = StudioSetting::publicSettings();
        $general = app(GeneralSettings::class);

        return view('content.cms.navigation', compact('studio', 'general'));
    }

    public function updateNavigation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:100'],
            'nav_cta_label' => ['nullable', 'string', 'max:80'],
            'nav_cta_url' => ['nullable', 'string', 'max:255'],
            'announcement_enabled' => ['sometimes', 'boolean'],
            'announcement_text' => ['nullable', 'string', 'max:200'],
            'announcement_url' => ['nullable', 'string', 'max:255'],
            'primary_links' => ['nullable', 'array'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
        ]);

        $general = app(GeneralSettings::class);
        $general->brand_name = $data['brand_name'];
        $general->announcement_enabled = $request->boolean('announcement_enabled');
        $general->announcement_text = $data['announcement_text'] ?? null;
        $general->announcement_url = $data['announcement_url'] ?? null;

        if ($request->hasFile('logo')) {
            $asset = $this->storeMediaAsset($request->file('logo'), 'brand', 'Brand Logo', $data['brand_name'], ['navigation' => 'logo']);
            $general->logo_path = $asset->path;
        }
        $general->save();

        $studio = StudioSetting::query()->firstOrFail();
        $copy = $studio->page_copy ?? [];
        if (isset($data['nav_cta_label'])) {
            $copy['nav_cta'] = $data['nav_cta_label'];
        }
        if (isset($data['nav_cta_url'])) {
            $copy['nav_cta_url'] = $data['nav_cta_url'];
        }
        $sections = $studio->page_sections ?? [];
        if (isset($data['primary_links'])) {
            $sections['primary_links'] = array_values(array_filter($data['primary_links'], fn ($l) => ! empty($l['title']) && ! empty($l['url'])));
        }
        $studio->update(['page_copy' => $copy, 'page_sections' => $sections, 'managed_by' => 'admin']);

        $this->flushCaches();
        flash()->success('Navigation settings updated.');

        return back();
    }

    public function editFooter()
    {
        $studio = StudioSetting::publicSettings();
        $general = app(GeneralSettings::class);
        $integrations = app(IntegrationSettings::class);
        $pages = Page::query()->orderBy('footer_group')->orderBy('sort_order')->get();

        return view('content.cms.footer', compact('studio', 'general', 'integrations', 'pages'));
    }

    public function updateFooter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tagline' => ['required', 'string', 'max:200'],
            'footer_text' => ['required', 'string', 'max:255'],
            'newsletter_enabled' => ['sometimes', 'boolean'],
            'newsletter_title' => ['nullable', 'string', 'max:150'],
            'newsletter_body' => ['nullable', 'string', 'max:350'],
            'social_links' => ['nullable', 'array'],
            'page_copy' => ['nullable', 'array'],
            'footer_links' => ['nullable', 'array'],
        ]);

        $general = app(GeneralSettings::class);
        $general->tagline = $data['tagline'];
        $general->footer_text = $data['footer_text'];
        if (isset($data['social_links'])) {
            $general->social_links = array_filter($data['social_links']);
        }
        $general->save();

        $integrations = app(IntegrationSettings::class);
        $integrations->newsletter_enabled = $request->boolean('newsletter_enabled');
        if (isset($data['newsletter_title'])) {
            $integrations->newsletter_title = $data['newsletter_title'];
        }
        if (isset($data['newsletter_body'])) {
            $integrations->newsletter_body = $data['newsletter_body'];
        }
        $integrations->save();

        $studio = StudioSetting::query()->firstOrFail();
        $copy = array_replace($studio->page_copy ?? [], $data['page_copy'] ?? []);
        $sections = $studio->page_sections ?? [];
        if (isset($data['footer_links'])) {
            $sections['footer_links'] = array_values(array_filter($data['footer_links'], fn ($l) => ! empty($l['title']) && ! empty($l['url'])));
        }
        $studio->update(['page_copy' => $copy, 'page_sections' => $sections, 'managed_by' => 'admin']);

        $this->flushCaches();
        flash()->success('Footer content and navigation updated.');

        return back();
    }

    public function mediaIndex(Request $request)
    {
        $this->syncInitialMediaLibrary();

        $query = MediaAsset::query()->latest();
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('q')) {
            $term = '%' . $request->string('q') . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('alt_text', 'like', $term)->orWhere('file_name', 'like', $term));
        }

        $assets = $query->paginate(24)->withQueryString();

        return view('content.cms.media', compact('assets'));
    }

    public function mediaStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg,mp4,webm,pdf', 'max:20480'],
            'title' => ['nullable', 'string', 'max:200'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:product,page,brand,video,document,general'],
        ]);

        $file = $request->file('file');
        $this->storeMediaAsset($file, $data['category'], $data['title'] ?: $file->getClientOriginalName(), $data['alt_text'] ?? null);

        flash()->success('Media asset uploaded to library.');

        return back();
    }

    public function mediaUpdate(Request $request, MediaAsset $mediaAsset): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:product,page,brand,video,document,general'],
            'replacement_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg,mp4,webm,pdf', 'max:20480'],
        ]);

        if ($request->hasFile('replacement_file')) {
            abort_if($mediaAsset->disk === 'assets', 403, 'Replace hero images in the Home Page editor.');
            $file = $request->file('replacement_file');
            $path = $file->store('cms-media/' . $data['category'], 'public');
            $mediaAsset->file_name = $file->getClientOriginalName();
            $mediaAsset->path = $path;
            $mediaAsset->mime_type = $file->getMimeType();
            $mediaAsset->size = $file->getSize();
        }

        $mediaAsset->title = $data['title'];
        $mediaAsset->alt_text = $data['alt_text'];
        $mediaAsset->category = $data['category'];
        $mediaAsset->save();

        flash()->success('Media metadata updated.');

        return back();
    }

    public function mediaDestroy(MediaAsset $mediaAsset): RedirectResponse
    {
        if ($mediaAsset->isInUse() || str_starts_with($mediaAsset->path, 'liquid/')) {
            flash()->error('Cannot delete media asset currently referenced by published website pages or products.');

            return back();
        }

        if ($mediaAsset->disk === 'public' && Storage::disk('public')->exists($mediaAsset->path)) {
            Storage::disk('public')->delete($mediaAsset->path);
        }
        $mediaAsset->delete();

        flash()->success('Media asset deleted.');

        return back();
    }

    public function editCustomPage(string $slug)
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        return redirect()->route('pages.edit', $page);
    }

    public function rollbackRevision(CmsPageRevision $revision): RedirectResponse
    {
        $payload = $revision->payload ?? [];
        if ($revision->page_key === 'home') {
            $studio = StudioSetting::query()->firstOrFail();
            $studio->fill($payload)->save();
        } elseif ($revision->page_key === 'about') {
            Page::query()->where('slug', 'about')->update(array_intersect_key($payload, array_flip(['title', 'summary', 'body', 'sections', 'meta_title', 'meta_description'])));
        } elseif (in_array($revision->page_key, ['products', 'dealership', 'contact', 'navigation', 'footer'], true)) {
            $studio = StudioSetting::query()->firstOrFail();
            if (isset($payload['page_copy']) && is_array($payload['page_copy'])) {
                $studio->page_copy = array_replace($studio->page_copy ?? [], $payload['page_copy']);
            }
            if (isset($payload['onboarding_steps']) && is_array($payload['onboarding_steps'])) {
                $sections = $studio->page_sections ?? [];
                $sections['dealership_onboarding'] = $payload['onboarding_steps'];
                $studio->page_sections = $sections;
            }
            $studio->save();
        }

        $this->flushCaches();
        flash()->success('Rolled back ' . $revision->page_key . ' content to revision #' . $revision->id . '.');

        return back();
    }

    private function storeMediaAsset(UploadedFile $file, string $category, string $title, ?string $altText = null, ?array $usage = null): MediaAsset
    {
        $path = $file->store('cms-media/' . $category, 'public');

        return MediaAsset::registerUpload($file, 'public', $path, $category, $title, $altText, $usage);
    }

    private function syncInitialMediaLibrary(): void
    {
        if (MediaAsset::query()->exists()) {
            return;
        }
        $defaults = [
            ['path' => 'liquid/water.webp', 'title' => 'Drinking Water Studio Bottle', 'category' => 'product', 'usage' => ['page' => 'home,products']],
            ['path' => 'liquid/electrolyte.webp', 'title' => 'Electrolyte Sport Bottle', 'category' => 'product', 'usage' => ['page' => 'home,products']],
            ['path' => 'liquid/juice.webp', 'title' => 'Fruit Juice Bottle', 'category' => 'product', 'usage' => ['page' => 'home,products']],
            ['path' => 'liquid/filling.webp', 'title' => 'Manufacturing & Quality Filling Line', 'category' => 'page', 'usage' => ['page' => 'home,about']],
            ['path' => 'liquid/delivery.webp', 'title' => 'Regional Distribution & Pallet Freight', 'category' => 'page', 'usage' => ['page' => 'home,dealership']],
        ];
        foreach ($defaults as $d) {
            $full = public_path($d['path']);
            MediaAsset::query()->create([
                'uuid' => (string) Str::uuid(),
                'title' => $d['title'],
                'alt_text' => $d['title'],
                'file_name' => basename($d['path']),
                'disk' => 'public',
                'path' => $d['path'],
                'mime_type' => 'image/webp',
                'size' => is_file($full) ? filesize($full) : 0,
                'category' => $d['category'],
                'usage_map' => $d['usage'],
            ]);
        }
    }

    private function flushCaches(): void
    {
        foreach (['storefront:nav', 'storefront:footer', 'storefront:sitemap-pages'] as $key) {
            Cache::forget($key);
        }
    }
}
