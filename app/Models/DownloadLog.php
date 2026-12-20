<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadLog extends Model
{
    protected $fillable = ['customer_id', 'product_asset_id', 'ip_address', 'user_agent'];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<ProductAsset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(ProductAsset::class, 'product_asset_id');
    }
}
