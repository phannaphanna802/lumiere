<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\AiUsageOverview;
use App\Services\ReportService;
use App\Services\SettingsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports, AiUsageOverview $aiUsage, SettingsService $settings): View
    {
        $daily = $reports->sales('daily');
        $monthly = $reports->sales('monthly');
        $thisMonth = $reports->totals(now()->startOfMonth(), now());

        return view('admin.dashboard', [
            'stats' => [
                'revenue' => (float) Order::query()->revenue()->sum('total'),
                'orders' => Order::count(),
                'customers' => User::query()->customers()->count(),
                'products' => Product::count(),
                'pending' => Order::where('status', OrderStatus::Pending->value)->count(),
                'low_stock' => Product::query()->lowStock()->count(),
            ],
            'thisMonth' => $thisMonth,
            'charts' => [
                'daily' => ['labels' => $daily->pluck('label'), 'revenue' => $daily->pluck('revenue'), 'orders' => $daily->pluck('orders')],
                'monthly' => ['labels' => $monthly->pluck('label'), 'revenue' => $monthly->pluck('revenue'), 'orders' => $monthly->pluck('orders')],
                'status' => $reports->ordersByStatus(),
            ],
            'bestSellers' => $reports->bestSellers(5),
            'recentOrders' => Order::query()->latest()->limit(7)->get(),
            'lowStockProducts' => Product::query()->lowStock()->with('images')->orderBy('stock')->limit(5)->get(),
            'activities' => ActivityLog::query()->with('user:id,name')->latest('id')->limit(8)->get(),
            'aiUsage' => $aiUsage->currentMonth($settings),
        ]);
    }
}
