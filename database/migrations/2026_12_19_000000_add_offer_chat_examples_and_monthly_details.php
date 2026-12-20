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
            $table->json('chat_examples')->nullable();
        });
        Schema::table('offer_tiers', function (Blueprint $table) {
            $table->text('monthly_details')->nullable();
        });

        // Populate only the new fields. Reseeding would replace live prices and custom offers.
        $catalog = require database_path('content/vita-origin-catalog.php');
        foreach ($catalog['offers'] as $offer) {
            $row = DB::table('studio_offers')->where('slug', $offer['slug']);
            if (! empty($offer['chat_examples'])) {
                $row->update(['chat_examples' => json_encode($offer['chat_examples'], JSON_THROW_ON_ERROR)]);
            }
            foreach ($offer['tiers'] as $tier) {
                if (! empty($tier['monthly_details'])) {
                    DB::table('offer_tiers')->where('studio_offer_id', $row->value('id'))
                        ->where('booking_key', $tier['booking_key'])
                        ->update(['monthly_details' => $tier['monthly_details']]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('offer_tiers', fn (Blueprint $table) => $table->dropColumn('monthly_details'));
        Schema::table('studio_offers', fn (Blueprint $table) => $table->dropColumn('chat_examples'));
    }
};
