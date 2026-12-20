<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ORIGINAL = [
        'website-ai-sales-assistant' => [
            ['q' => 'Is this suitable for agency client sites?', 'a' => 'Yes. Many engagements are delivered through an agency that owns the client relationship.'],
            ['q' => 'What is included in setup?', 'a' => 'The published chat-agent setup package and optional monthly monitoring when selected.'],
        ],
        'ai-powered-workforce' => [
            ['q' => 'Can agencies resell agent builds?', 'a' => 'Yes as a partner engagement. White-label presentation is available when scoped.'],
            ['q' => 'How do we start?', 'a' => 'Begin with the published automation starting price for a single workflow, or request a custom quote for multi-agent systems.'],
        ],
        'brand-promo-spotlight' => [
            ['q' => 'Are prices fixed?', 'a' => 'Standard lengths use published fixed package pricing. Broader campaigns are quoted.'],
            ['q' => 'Can this support retainer clients?', 'a' => 'Yes. Recurring collaboration can be scoped after the first successful delivery.'],
        ],
        'build-your-idea' => [
            ['q' => 'Is there a fixed app price?', 'a' => 'No. Applications differ. A published starting point covers early scoped work; full platforms are custom quoted.'],
            ['q' => 'Can an agency bring us in behind the scenes?', 'a' => 'Yes. Vita-Origin often operates as the engineering partner while the agency leads the client.'],
        ],
        'broken-site-rescue' => [
            ['q' => 'How fast can you start?', 'a' => 'As soon as access and reproduction details are available. Single-issue packages are designed for speed.'],
            ['q' => 'Will you take over an agency client quietly?', 'a' => 'Yes when asked. Communication boundaries are agreed so your client relationship stays intact.'],
        ],
    ];

    public function up(): void
    {
        $this->refreshQuestions();
    }

    public function down(): void
    {
        $this->refreshQuestions(rollback: true);
    }

    private function refreshQuestions(bool $rollback = false): void
    {
        $catalog = require database_path('content/vita-origin-catalog.php');
        foreach ($catalog['offers'] as $offer) {
            $original = self::ORIGINAL[$offer['slug']] ?? null;
            if (! $original) {
                continue;
            }

            $row = DB::table('studio_offers')->where('slug', $offer['slug'])->where('managed_by', 'catalog-seeder');
            $current = json_decode($row->value('faqs') ?? 'null', true);
            // MySQL can reorder object keys. Keep any edited questions or answers intact.
            if ($current == ($rollback ? $offer['faqs'] : $original)) {
                $row->update(['faqs' => json_encode($rollback ? $original : $offer['faqs'], JSON_THROW_ON_ERROR)]);
            }
        }
    }
};
