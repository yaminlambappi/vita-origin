<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;

/**
 * First-party daily counters (page views, checkout clicks) per product or bundle.
 */
class DailyStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['trackable_type', 'trackable_id', 'date', 'views', 'checkout_clicks'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function trackable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function record(Model $trackable, string $column): void
    {
        if (! in_array($column, ['views', 'checkout_clicks'], true)) {
            return;
        }

        static::query()->upsert(
            [[
                'trackable_type' => $trackable->getMorphClass(),
                'trackable_id' => $trackable->getKey(),
                'date' => now()->toDateString(),
                $column => 1,
            ]],
            ['trackable_type', 'trackable_id', 'date'],
            [$column => DB::raw("{$column} + 1")]
        );
    }
}
