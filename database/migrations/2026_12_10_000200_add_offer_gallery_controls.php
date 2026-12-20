<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_offers', function (Blueprint $table) {
            $table->boolean('show_in_gallery')->default(false);
            $table->string('clip_duration', 30)->nullable();
            $table->string('orientation', 12)->default('landscape');
        });
        foreach ([
            ['ai-video-trailers', 'harmonic-knot.webp', 'offer-film.svg'],
            ['website-chatbots', 'phase-fold.webp', 'offer-dialogue.svg'],
            ['landing-pages', 'standing-wave.webp', 'offer-page.svg'],
            ['custom-systems', 'quire-opened.svg', 'offer-system.svg'],
        ] as [$slug, $previous, $art]) {
            DB::table('studio_offers')->where('slug', $slug)->where('artwork', $previous)->whereNull('media_path')->update(['artwork' => $art]);
        }
    }

    public function down(): void
    {
        Schema::table('studio_offers', fn (Blueprint $table) => $table->dropColumn(['show_in_gallery', 'clip_duration', 'orientation']));
    }
};
