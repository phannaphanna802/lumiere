<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales analytics for the dashboard and Admin > Reports.
 * "Revenue" only counts orders that are confirmed, processing, shipped or delivered.
 */
class ReportService
{
    public const PERIODS = [
        'daily' => 'Daily (last 30 days)',
        'weekly' => 'Weekly (last 12 weeks)',
        'monthly' => 'Monthly (last 12 months)',
        'yearly' => 'Yearly (last 5 years)',
    ];

    /**
     * Sales grouped by period. Buckets with no sales are returned as zero
     * so charts show a continuous time line.
     *
     * @return Collection<int, array{key: string, label: string, orders: int, revenue: float, discount: float, average: float}>
     */
    public function sales(string $period = 'daily'): Collection
    {
        $period = array_key_exists($period, self::PERIODS) ? $period : 'daily';
        $now = CarbonImmutable::now();

        [$start, $count, $step, $keyFormat, $labelFormat] = match ($period) {
            'daily' => [$now->subDays(29)->startOfDay(), 30, 'addDay', 'Y-m-d', 'M j'],
            'weekly' => [$now->subWeeks(11)->startOfWeek(), 12, 'addWeek', 'o-\WW', '\W\k W'],
            'monthly' => [$now->subMonthsNoOverflow(11)->startOfMonth(), 12, 'addMonthNoOverflow', 'Y-m', 'M Y'],
            'yearly' => [$now->subYears(4)->startOfYear(), 5, 'addYear', 'Y', 'Y'],
        };

        $buckets = collect();
        $cursor = $start;

        for ($i = 0; $i < $count; $i++) {
            $label = $period === 'weekly' ? $cursor->format('M j') : $cursor->format($labelFormat);
            $buckets[$cursor->format($keyFormat)] = [
                'key' => $cursor->format($keyFormat), 'label' => $label,
                'orders' => 0, 'revenue' => 0.0, 'discount' => 0.0, 'average' => 0.0,
            ];
            $cursor = $cursor->{$step}();
        }

        // Grouping happens in PHP so the same code runs on MySQL and SQLite (tests).
        Order::query()->revenue()
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'total', 'discount_total'])
            ->each(function (Order $order) use (&$buckets, $keyFormat) {
                $key = $order->created_at->format($keyFormat);

                if (! $buckets->has($key)) {
                    return;
                }

                $bucket = $buckets[$key];
                $bucket['orders']++;
                $bucket['revenue'] += (float) $order->total;
                $bucket['discount'] += (float) $order->discount_total;
                $buckets[$key] = $bucket;
            });

        return $buckets->map(function (array $bucket) {
            $bucket['revenue'] = round($bucket['revenue'], 2);
            $bucket['discount'] = round($bucket['discount'], 2);
            $bucket['average'] = $bucket['orders'] ? round($bucket['revenue'] / $bucket['orders'], 2) : 0.0;

            return $bucket;
        })->values();
    }

    /** @return Collection<int, object{product_id: ?int, product_name: string, sku: string, units: int, revenue: string}> */
    public function bestSellers(int $limit = 10, ?CarbonInterface $since = null): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', OrderStatus::revenueStatuses())
            ->when($since, fn ($q) => $q->where('orders.created_at', '>=', $since))
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.sku')
            ->orderByDesc('units')
            ->limit($limit)
            ->get([
                'order_items.product_id',
                'order_items.product_name',
                'order_items.sku',
                DB::raw('SUM(order_items.quantity) as units'),
                DB::raw('SUM(order_items.line_total) as revenue'),
            ]);
    }

    /** Customers ranked by realised spend. */
    public function topCustomers(int $limit = 20): Collection
    {
        return User::query()->customers()
            ->withCount(['orders as orders_count' => fn ($q) => $q->revenue()])
            ->withSum(['orders as total_spent' => fn ($q) => $q->revenue()], 'total')
            ->orderByDesc('total_spent')
            ->limit($limit)
            ->get();
    }

    /** @return array<string, int> order count per status */
    public function ordersByStatus(): array
    {
        $counts = Order::query()->select('status', DB::raw('COUNT(*) as aggregate'))->groupBy('status')->pluck('aggregate', 'status');

        return collect(OrderStatus::cases())
            ->mapWithKeys(fn (OrderStatus $status) => [$status->label() => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    /** Totals for a date range + the % change against the previous range of the same length. */
    public function totals(CarbonInterface $from, CarbonInterface $to): array
    {
        $current = $this->rangeTotals($from, $to);
        $length = $from->diffInSeconds($to);
        $previous = $this->rangeTotals($from->copy()->subSeconds($length + 1), $from->copy()->subSecond());

        $change = fn (float $now, float $before): ?float => $before > 0 ? round(($now - $before) / $before * 100, 1) : null;

        return [
            'revenue' => $current['revenue'],
            'orders' => $current['orders'],
            'average' => $current['orders'] ? round($current['revenue'] / $current['orders'], 2) : 0.0,
            'revenue_change' => $change($current['revenue'], $previous['revenue']),
            'orders_change' => $change($current['orders'], $previous['orders']),
        ];
    }

    protected function rangeTotals(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = Order::query()->revenue()->whereBetween('created_at', [$from, $to])
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue')->first();

        return ['orders' => (float) $row->orders, 'revenue' => (float) $row->revenue];
    }
}
