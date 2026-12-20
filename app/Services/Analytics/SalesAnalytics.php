<?php

namespace App\Services\Analytics;

use App\Models\Customer;
use App\Models\DailyStat;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales reporting built on SQL aggregates. Test purchases are always excluded.
 * Gross = amount charged; refunds = amount returned; net = gross - refunds.
 * Gumroad fees are reported separately.
 */
class SalesAnalytics
{
    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public function __construct(CarbonInterface $from, CarbonInterface $to)
    {
        $this->from = CarbonImmutable::instance($from)->startOfDay();
        $this->to = CarbonImmutable::instance($to)->endOfDay();
    }

    public static function forRange(?string $range, ?string $from = null, ?string $to = null): self
    {
        $today = CarbonImmutable::today();

        if ($range === 'custom' && $from && $to) {
            try {
                $start = CarbonImmutable::parse($from);
                $end = CarbonImmutable::parse($to);

                return $start->lte($end) ? new self($start, $end) : new self($end, $start);
            } catch (\Throwable) {
                // fall through to the default range
            }
        }

        return match ($range) {
            '7d' => new self($today->subDays(6), $today),
            '90d' => new self($today->subDays(89), $today),
            '12m' => new self($today->subMonths(12)->addDay(), $today),
            'ytd' => new self($today->startOfYear(), $today),
            default => new self($today->subDays(29), $today),
        };
    }

    private function orders(): Builder
    {
        return Order::query()->countable()->whereBetween('purchased_at', [$this->from, $this->to]);
    }

    /**
     * @return array<string, int|float>
     */
    public function summary(): array
    {
        $row = $this->orders()->toBase()->selectRaw(
            'COUNT(*) as orders,
             COALESCE(SUM(amount_cents), 0) as gross,
             COALESCE(SUM(refunded_amount_cents), 0) as refunds,
             COALESCE(SUM(gumroad_fee_cents), 0) as fees,
             COALESCE(SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END), 0) as successful,
             COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as refunded_orders,
             COALESCE(SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END), 0) as disputed_orders,
             COUNT(DISTINCT customer_id) as buyers',
            [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED, Order::STATUS_DISPUTED, Order::STATUS_CHARGEBACK]
        )->first();

        $gross = (int) $row->gross;
        $refunds = (int) $row->refunds;
        $orders = (int) $row->orders;

        return [
            'orders' => $orders,
            'successful' => (int) $row->successful,
            'refunded_orders' => (int) $row->refunded_orders,
            'disputed_orders' => (int) $row->disputed_orders,
            'gross' => $gross,
            'refunds' => $refunds,
            'net' => $gross - $refunds,
            'fees' => (int) $row->fees,
            'average_order' => $orders > 0 ? (int) round($gross / $orders) : 0,
            'buyers' => (int) $row->buyers,
            'new_customers' => Customer::query()->whereBetween('created_at', [$this->from, $this->to])->count(),
            'total_customers' => Customer::query()->count(),
        ];
    }

    /**
     * Gross and refunds per day (or per month for ranges over 120 days).
     *
     * @return array{labels: array<int, string>, gross: array<int, float>, refunds: array<int, float>, orders: array<int, int>}
     */
    public function series(): array
    {
        $monthly = $this->from->diffInDays($this->to) > 120;
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $rows = $this->orders()->toBase()
            ->selectRaw("DATE_FORMAT(purchased_at, '{$format}') as bucket, COUNT(*) as orders, SUM(amount_cents) as gross, SUM(refunded_amount_cents) as refunds")
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');

        $labels = $gross = $refunds = $orders = [];
        $period = CarbonPeriod::create($this->from, $monthly ? '1 month' : '1 day', $this->to);

        foreach ($period as $date) {
            $key = $date->format($monthly ? 'Y-m' : 'Y-m-d');
            $labels[] = $date->format($monthly ? 'M Y' : 'j M');
            $gross[] = round(((int) ($rows[$key]->gross ?? 0)) / 100, 2);
            $refunds[] = round(((int) ($rows[$key]->refunds ?? 0)) / 100, 2);
            $orders[] = (int) ($rows[$key]->orders ?? 0);
        }

        return compact('labels', 'gross', 'refunds', 'orders');
    }

    /**
     * Revenue and units per product/bundle, best sellers first.
     */
    public function productPerformance(int $limit = 10): Collection
    {
        $sales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.is_test', false)
            ->whereBetween('orders.purchased_at', [$this->from, $this->to])
            ->selectRaw('order_items.product_id, order_items.bundle_id, MAX(order_items.name) as name,
                SUM(order_items.quantity) as units,
                SUM(orders.amount_cents) as gross,
                SUM(orders.refunded_amount_cents) as refunds')
            ->groupBy('order_items.product_id', 'order_items.bundle_id')
            ->orderByDesc('gross')
            ->limit($limit)
            ->get();

        $stats = DailyStat::query()->toBase()
            ->whereBetween('date', [$this->from->toDateString(), $this->to->toDateString()])
            ->selectRaw('trackable_type, trackable_id, SUM(views) as views, SUM(checkout_clicks) as clicks')
            ->groupBy('trackable_type', 'trackable_id')
            ->get()
            ->keyBy(fn ($row) => $row->trackable_type . ':' . $row->trackable_id);

        return $sales->map(function ($row) use ($stats) {
            $key = $row->product_id ? 'product:' . $row->product_id : ($row->bundle_id ? 'bundle:' . $row->bundle_id : null);
            $stat = $key ? $stats->get($key) : null;
            $views = (int) ($stat->views ?? 0);
            $clicks = (int) ($stat->clicks ?? 0);

            return (object) [
                'name' => $row->name,
                'product_id' => $row->product_id,
                'bundle_id' => $row->bundle_id,
                'units' => (int) $row->units,
                'gross' => (int) $row->gross,
                'refunds' => (int) $row->refunds,
                'net' => (int) $row->gross - (int) $row->refunds,
                'views' => $views,
                'checkout_clicks' => $clicks,
                'conversion' => $views > 0 ? round(((int) $row->units / $views) * 100, 2) : null,
            ];
        });
    }

    /**
     * Products with page views or checkout clicks in the period, including those without sales.
     */
    public function traffic(int $limit = 10): Collection
    {
        return DailyStat::query()
            ->with('trackable:id,name')
            ->whereBetween('date', [$this->from->toDateString(), $this->to->toDateString()])
            ->selectRaw('trackable_type, trackable_id, SUM(views) as views, SUM(checkout_clicks) as clicks')
            ->groupBy('trackable_type', 'trackable_id')
            ->orderByDesc('views')
            ->limit($limit)
            ->get();
    }

    public function discountUsage(): Collection
    {
        return $this->orders()->toBase()
            ->whereNotNull('discount_code')
            ->selectRaw('discount_code, COUNT(*) as uses, SUM(amount_cents) as gross')
            ->groupBy('discount_code')
            ->orderByDesc('uses')
            ->get();
    }

    /**
     * Referrers reported by Gumroad on each sale, grouped by host.
     */
    public function referrers(int $limit = 8): Collection
    {
        return $this->orders()->toBase()
            ->selectRaw('referrer, COUNT(*) as orders, SUM(amount_cents) as gross')
            ->groupBy('referrer')
            ->get()
            ->groupBy(function ($row) {
                $host = $row->referrer ? parse_url($row->referrer, PHP_URL_HOST) : null;

                return $host ? preg_replace('/^www\./', '', $host) : ($row->referrer && $row->referrer !== 'direct' ? $row->referrer : 'Direct / unknown');
            })
            ->map(fn (Collection $rows, string $source) => (object) [
                'source' => $source,
                'orders' => (int) $rows->sum('orders'),
                'gross' => (int) $rows->sum('gross'),
            ])
            ->sortByDesc('orders')
            ->take($limit)
            ->values();
    }

    public function recentOrders(int $limit = 8): Collection
    {
        return Order::query()->with('customer:id,name,email')->latest('purchased_at')->limit($limit)->get();
    }
}
