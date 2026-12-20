<?php

use App\Services\Content\StorefrontContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_settings', fn (Blueprint $table) => $table->json('page_sections')->nullable());
        Schema::table('studio_offers', fn (Blueprint $table) => $table->string('detail_image_url', 1500)->nullable());

        DB::table('studio_offers')->eachById(function (object $offer): void {
            $image = match ($offer->demo_category) {
                'Bundle' => 'study-detail-01.webp',
                'Rescue' => 'study-detail-03.webp',
                'Call', 'Founding' => 'study-detail-02.webp',
                default => 'studio-film-still.webp',
            };
            DB::table('studio_offers')->where('id', $offer->id)->update(['detail_image_url' => '/img/studies/' . $image]);
        });

        $defaults = StorefrontContent::launchDefaults()['studio'];

        DB::table('studio_settings')->eachById(function (object $studio) use ($defaults): void {
            $copy = array_replace($defaults['page_copy'], json_decode($studio->page_copy ?? '{}', true) ?? []);
            $sections = $defaults['page_sections'];
            if ($copy['services_lead'] === 'Seven ways to start. Each one has a public starting price, or a clear way to get a quote.') {
                $copy['services_lead'] = ':service_count ways to start. Each one has a public starting price, or a clear way to get a quote.';
            }
            foreach (range(1, 3) as $number) {
                $item = [];
                foreach (['title' => "router_q{$number}", 'caption' => "router_a{$number}", 'url' => "router_url_{$number}", 'image' => "router_image_{$number}"] as $field => $oldKey) {
                    if (array_key_exists($oldKey, $copy)) {
                        $item[$field] = $copy[$oldKey];
                        unset($copy[$oldKey]);
                    }
                }
                if (! empty($item['title']) && ! empty($item['url'])) {
                    $sections['start_here'][] = $item;
                }
            }

            DB::table('studio_settings')->where('id', $studio->id)->update([
                'page_copy' => json_encode($copy, JSON_THROW_ON_ERROR),
                'page_sections' => json_encode($sections, JSON_THROW_ON_ERROR),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('studio_offers', fn (Blueprint $table) => $table->dropColumn('detail_image_url'));
        Schema::table('studio_settings', fn (Blueprint $table) => $table->dropColumn('page_sections'));
    }
};
