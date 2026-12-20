<?php

namespace App\Jobs;

use App\Mail\ProductUpdateMail;
use App\Models\Customer;
use App\Models\ProductVersion;
use App\Services\Commerce\EntitlementService;
use App\Services\CustomerMailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Emails every customer entitled to a product about a new version. Each
 * customer gets one queued email; the version is stamped so it is never sent twice.
 */
class SendProductUpdateNotifications implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $productVersionId) {}

    public function handle(EntitlementService $entitlements, CustomerMailer $mailer): void
    {
        $version = ProductVersion::with('product')->find($this->productVersionId);

        if (! $version || $version->notified_at !== null) {
            return;
        }

        $version->forceFill(['notified_at' => now()])->save();

        $entitlements->customersEntitledTo($version->product)
            ->orderBy('id')
            ->chunkById(200, function ($customers) use ($version, $mailer) {
                /** @var Customer $customer */
                foreach ($customers as $customer) {
                    $mailer->send(
                        $customer->email,
                        new ProductUpdateMail($version->product, $version, $mailer->libraryLink($customer, CustomerMailer::PURCHASE_LINK_MINUTES)),
                        'product_update',
                        $customer,
                        $version->product,
                    );
                }
            });
    }
}
