<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferTier extends Model
{
    protected $fillable = ['studio_offer_id', 'booking_key', 'name', 'format', 'summary', 'price', 'monthly', 'monthly_details', 'from', 'delivery', 'sort_order', 'price_label', 'managed_by', 'content_hash'];

    protected function casts(): array
    {
        return ['from' => 'boolean'];
    }
}
