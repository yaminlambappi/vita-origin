<?php

namespace App\Console\Commands;

use App\Services\Gumroad\GumroadApiException;
use App\Services\Gumroad\GumroadClient;
use App\Services\Gumroad\GumroadSaleProcessor;
use App\Services\Gumroad\InvalidWebhookException;
use App\Services\Gumroad\SaleData;
use Illuminate\Console\Command;

/**
 * Pings can be dropped after Gumroad's retries run out, so recent sales are
 * periodically read from the API and reconciled with local orders.
 */
class ReconcileGumroadSales extends Command
{
    protected $signature = 'gumroad:reconcile {--days=3 : How many days back to check}';

    protected $description = 'Create missing orders and sync refund/dispute status from the Gumroad Sales API';

    public function handle(GumroadClient $client, GumroadSaleProcessor $processor): int
    {
        if (! $client->isConfigured()) {
            $this->warn('GUMROAD_ACCESS_TOKEN is not set; nothing to reconcile.');

            return self::SUCCESS;
        }

        $after = now()->subDays(max(1, (int) $this->option('days')))->toDateString();
        $pageKey = null;
        $processed = $skipped = 0;

        do {
            try {
                $page = $client->listSales($after, $pageKey);
            } catch (GumroadApiException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            foreach ($page['sales'] as $sale) {
                try {
                    $processor->record(SaleData::fromApi($sale), 'api');
                    $processed++;
                } catch (InvalidWebhookException $e) {
                    $skipped++;
                    $this->line("Skipped {$sale['id']}: {$e->getMessage()}");
                }
            }

            $pageKey = $page['next_page_key'];
        } while ($pageKey);

        $this->info("Reconciled {$processed} sale(s) since {$after}; skipped {$skipped}.");

        return self::SUCCESS;
    }
}
