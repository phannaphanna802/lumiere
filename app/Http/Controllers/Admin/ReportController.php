<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $period = $request->validate(['period' => ['nullable', Rule::in(array_keys(ReportService::PERIODS))]])['period'] ?? 'daily';
        $sales = $this->reports->sales($period);

        return view('admin.reports.index', [
            'period' => $period,
            'periods' => ReportService::PERIODS,
            'sales' => $sales,
            'chart' => ['labels' => $sales->pluck('label'), 'revenue' => $sales->pluck('revenue'), 'orders' => $sales->pluck('orders')],
            'summary' => [
                'revenue' => $sales->sum('revenue'),
                'orders' => $sales->sum('orders'),
                'discount' => $sales->sum('discount'),
                'average' => $sales->sum('orders') ? round($sales->sum('revenue') / $sales->sum('orders'), 2) : 0,
            ],
            'bestSellers' => $this->reports->bestSellers(10),
            'topCustomers' => $this->reports->topCustomers(10),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $date = now()->format('Y-m-d');

        return match ($report) {
            'sales' => $this->exportSales($request, $date),
            'products' => Csv::download("best-selling-products-{$date}.csv", ['Product', 'SKU', 'Units sold', 'Revenue'],
                $this->reports->bestSellers(500)->map(fn ($row) => [$row->product_name, $row->sku, $row->units, number_format((float) $row->revenue, 2, '.', '')])
            ),
            'customers' => Csv::download("customers-{$date}.csv", ['Name', 'Email', 'Orders', 'Total spent', 'Registered'],
                $this->reports->topCustomers(5000)->map(fn ($user) => [
                    $user->name, $user->email, $user->orders_count, number_format((float) $user->total_spent, 2, '.', ''), $user->created_at->toDateString(),
                ])
            ),
            default => abort(404),
        };
    }

    protected function exportSales(Request $request, string $date): StreamedResponse
    {
        $period = array_key_exists((string) $request->query('period'), ReportService::PERIODS) ? $request->query('period') : 'daily';

        return Csv::download("sales-{$period}-{$date}.csv", ['Period', 'Orders', 'Revenue', 'Discounts', 'Average order'],
            $this->reports->sales($period)->map(fn ($row) => [
                $row['key'], $row['orders'], number_format($row['revenue'], 2, '.', ''),
                number_format($row['discount'], 2, '.', ''), number_format($row['average'], 2, '.', ''),
            ])
        );
    }
}
