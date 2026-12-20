<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSettingsRequest;
use App\Models\Page;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Settings;

class StoreSettingsController extends Controller
{
    private const CLASSES = [
        'general' => GeneralSettings::class,
        'homepage' => HomepageSettings::class,
        'seo' => SeoSettings::class,
        'integrations' => IntegrationSettings::class,
    ];

    public function edit()
    {
        return view('content.settings.edit', [
            'general' => app(GeneralSettings::class),
            'homepage' => app(HomepageSettings::class),
            'seo' => app(SeoSettings::class),
            'integrations' => app(IntegrationSettings::class),
            'tab' => in_array(request('tab'), StoreSettingsRequest::GROUPS, true) ? request('tab') : 'general',
            'socialNetworks' => StoreSettingsRequest::SOCIAL_NETWORKS,
            'environment' => [
                'Private file storage: ' . config('filesystems.assets_disk') => true,
                'Media storage: ' . config('media-library.disk_name') => true,
                'Mail driver: ' . config('mail.default') => config('mail.default') !== 'log',
                'Queue connection: ' . config('queue.default') => config('queue.default') !== 'sync',
            ],
            'unpublishedLegalPages' => Page::query()->where('footer_group', 'legal')->where('is_published', false)->pluck('title'),
        ]);
    }

    public function update(StoreSettingsRequest $request, string $group): RedirectResponse
    {
        /** @var Settings $settings */
        $settings = app(self::CLASSES[$group]);
        $data = $request->validated();

        if ($group === 'general') {
            $data['social_links'] = collect($data['social_links'] ?? [])
                ->only(array_keys(StoreSettingsRequest::SOCIAL_NETWORKS))
                ->filter()
                ->all();
            $data['logo_path'] = $this->storeImage($request, 'logo', 'remove_logo', app(GeneralSettings::class)->logo_path);
            unset($data['logo'], $data['remove_logo']);
        }

        if ($group === 'seo') {
            $data['og_image_path'] = $this->storeImage($request, 'og_image', 'remove_og_image', app(SeoSettings::class)->og_image_path);
            $data['twitter_handle'] = isset($data['twitter_handle']) ? ltrim($data['twitter_handle'], '@') : null;
            unset($data['og_image'], $data['remove_og_image']);
        }

        $settings->fill($data)->save();

        flash()->success('Settings saved.');

        return redirect()->route('settings.edit', ['tab' => $group]);
    }

    private function storeImage(StoreSettingsRequest $request, string $field, string $removeField, ?string $current): ?string
    {
        $disk = Storage::disk('public');

        if ($request->hasFile($field)) {
            $path = $request->file($field)->storeAs('branding', Str::random(24) . '.' . strtolower($request->file($field)->getClientOriginalExtension()), 'public');
            if ($current) {
                $disk->delete($current);
            }

            return $path;
        }

        if ($request->boolean($removeField) && $current) {
            $disk->delete($current);

            return null;
        }

        return $current;
    }
}
