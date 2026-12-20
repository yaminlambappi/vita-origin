<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductAsset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductAsset>
 */
class ProductAssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'type' => 'package',
            'title' => 'Source files',
            'disk' => 'assets',
            'path' => 'products/test/' . Str::uuid() . '.zip',
            'original_name' => 'source.zip',
            'mime_type' => 'application/zip',
            'size' => 1024,
            'is_active' => true,
        ];
    }
}
