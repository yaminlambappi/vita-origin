<?php

namespace App\Console\Commands;

use App\Models\Bundle;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Scheduled items are already visible once due; this keeps their admin status accurate.
 */
class PublishScheduledContent extends Command
{
    protected $signature = 'catalog:publish-scheduled';

    protected $description = 'Mark scheduled products, bundles and posts as published once their publish time has passed';

    public function handle(): int
    {
        $count = 0;

        foreach ([Product::class, Bundle::class, Post::class] as $model) {
            $count += $model::query()
                ->where('status', 'scheduled')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->update(['status' => 'published']);
        }

        if ($count > 0) {
            Cache::forget('storefront:sitemap-pages');
        }

        $this->info("Published {$count} scheduled item(s).");

        return self::SUCCESS;
    }
}
