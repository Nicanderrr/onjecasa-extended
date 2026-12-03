<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $dateFrom = ! empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : now()->startOfDay()->subDays(6);
        $dateTo = ! empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : now()->endOfDay();

        if ($dateFrom->gt($dateTo)) {
            [$dateFrom, $dateTo] = [$dateTo->copy()->startOfDay(), $dateFrom->copy()->endOfDay()];
        }

        $branchId = BranchContext::activeId();
        $stats = [
            'product_count' => DB::table('pos_products')->when($branchId, fn ($query) => $query->where('branch_id', $branchId))->count(),
            'order_count' => DB::table('pos_orders')
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->count(),
            'sales_total' => (float) DB::table('pos_payments as p')
                ->join('pos_orders as o', 'o.id', '=', 'p.order_id')
                ->when($branchId, fn ($query) => $query->where('o.branch_id', $branchId))
                ->whereBetween('p.created_at', [$dateFrom, $dateTo])
                ->sum('p.amount'),
            'profit_total' => (float) DB::table('pos_order_items as items')
                ->join('pos_products as products', 'products.id', '=', 'items.product_id')
                ->join('pos_orders as orders', 'orders.id', '=', 'items.order_id')
                ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
                ->whereBetween('orders.created_at', [$dateFrom, $dateTo])
                ->selectRaw('COALESCE(SUM((items.price - COALESCE(items.cost_price, products.cost_price, 0)) * items.qty), 0) as total')
                ->value('total'),
            'cashier_count' => DB::table('users')
                ->when($branchId, function ($query) use ($branchId) {
                    $query->join('branch_user', 'branch_user.user_id', '=', 'users.id')
                        ->where('branch_user.branch_id', $branchId);
                })
                ->where('users.role', 'cashier')
                ->where('users.is_active', true)
                ->count(),
        ];

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $stats['active_projects'] = $stats['product_count'];
        $stats['outstanding_invoice_count'] = DB::table('pos_orders as orders')
            ->leftJoin('pos_payments as payments', 'payments.order_id', '=', 'orders.id')
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->whereNull('payments.id')
            ->whereNotIn('orders.status', ['paid', 'completed', 'cancelled', 'void'])
            ->count();
        $stats['outstanding_invoices'] = (float) DB::table('pos_orders as orders')
            ->leftJoin('pos_payments as payments', 'payments.order_id', '=', 'orders.id')
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->whereNull('payments.id')
            ->whereNotIn('orders.status', ['paid', 'completed', 'cancelled', 'void'])
            ->sum('orders.grand_total');
        $stats['net_profit_month'] = (float) DB::table('pos_order_items as items')
            ->join('pos_products as products', 'products.id', '=', 'items.product_id')
            ->join('pos_orders as orders', 'orders.id', '=', 'items.order_id')
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->whereBetween('orders.created_at', [$monthStart, $monthEnd])
            ->whereNotIn('orders.status', ['cancelled', 'void'])
            ->selectRaw('COALESCE(SUM((items.price - COALESCE(items.cost_price, products.cost_price, 0)) * items.qty), 0) as total')
            ->value('total');
        $stats['clients'] = DB::table('pos_orders')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->whereNotNull('customer_name')
            ->pluck('customer_name')
            ->map(fn ($name) => mb_strtolower(trim((string) $name)))
            ->filter(fn ($name) => $name !== '' && ! in_array($name, ['walk-in', 'walk in', 'walkin'], true))
            ->unique()
            ->count();

        $orders = DB::table('pos_orders as orders')
            ->leftJoin('users as cashier', 'cashier.id', '=', 'orders.cashier_user_id')
            ->select('orders.*', 'cashier.name as cashier_name')
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->whereBetween('orders.created_at', [$dateFrom, $dateTo])
            ->orderByDesc('orders.id')
            ->limit(10)
            ->get();

        $cashierPerformance = DB::table('users as cashier')
            ->when($branchId, function ($query) use ($branchId) {
                $query->join('branch_user', 'branch_user.user_id', '=', 'cashier.id')
                    ->where('branch_user.branch_id', $branchId);
            })
            ->leftJoin('pos_orders as orders', 'orders.cashier_user_id', '=', 'cashier.id')
            ->where('cashier.role', 'cashier')
            ->where(function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('orders.created_at', [$dateFrom, $dateTo])->orWhereNull('orders.id');
            })
            ->when($branchId, function ($query) use ($branchId) {
                $query->where(function ($inner) use ($branchId) {
                    $inner->where('orders.branch_id', $branchId)->orWhereNull('orders.id');
                });
            })
            ->groupBy('cashier.id', 'cashier.name', 'cashier.email', 'cashier.is_active')
            ->selectRaw('cashier.id, cashier.name, cashier.email, cashier.is_active, COUNT(orders.id) as order_count, COALESCE(SUM(orders.grand_total), 0) as sales_total, COALESCE(AVG(orders.grand_total), 0) as average_order, MAX(orders.created_at) as last_sale_at')
            ->orderByDesc('sales_total')
            ->limit(8)
            ->get();

        $chartStart = $dateFrom->copy()->startOfDay();
        $chartEnd = $dateTo->copy()->endOfDay();
        $days = (int) max(0, min(60, $chartStart->diffInDays($chartEnd)));
        $dailySales = DB::table('pos_payments')
            ->join('pos_orders', 'pos_orders.id', '=', 'pos_payments.order_id')
            ->when($branchId, fn ($query) => $query->where('pos_orders.branch_id', $branchId))
            ->selectRaw('DATE(pos_payments.created_at) as sale_date, SUM(pos_payments.amount) as total')
            ->whereBetween('pos_payments.created_at', [$chartStart, $chartEnd])
            ->groupByRaw('DATE(pos_payments.created_at)')
            ->pluck('total', 'sale_date');

        $trendDates = collect(range(0, $days))->map(fn (int $day) => $chartStart->copy()->addDays($day));
        $paymentMix = DB::table('pos_payments')
            ->join('pos_orders', 'pos_orders.id', '=', 'pos_payments.order_id')
            ->when($branchId, fn ($query) => $query->where('pos_orders.branch_id', $branchId))
            ->selectRaw('pos_payments.method, SUM(pos_payments.amount) as total')
            ->whereBetween('pos_payments.created_at', [$dateFrom, $dateTo])
            ->groupBy('pos_payments.method')
            ->orderByDesc('total')
            ->get();

        $inventoryWindowDays = 30;
        $inventorySince = now()->startOfDay()->subDays($inventoryWindowDays - 1);
        $recentUnitsSold = DB::table('pos_order_items as items')
            ->join('pos_orders as orders', 'orders.id', '=', 'items.order_id')
            ->when($branchId, fn ($query) => $query->where('orders.branch_id', $branchId))
            ->whereBetween('orders.created_at', [$inventorySince, now()->endOfDay()])
            ->select('items.product_id')
            ->selectRaw('SUM(items.qty) as units_sold')
            ->groupBy('items.product_id')
            ->get()
            ->pluck('units_sold', 'product_id');

        $inventoryRecords = DB::table('pos_products')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->select('id', 'name', 'stock')
            ->get()
            ->map(function ($product) use ($recentUnitsSold, $inventoryWindowDays) {
                $unitsSold = (float) ($recentUnitsSold[$product->id] ?? 0);
                $averageDailySales = $unitsSold / $inventoryWindowDays;
                $stock = max(0, (int) ($product->stock ?? 0));
                $coverDays = $averageDailySales > 0 ? min(60, $stock / $averageDailySales) : ($stock > 0 ? 60 : 0);

                if ($stock <= 0) {
                    $status = 'Out of stock';
                    $color = '#dc2626';
                } elseif ($averageDailySales <= 0 && $stock > 0) {
                    $status = 'Overstocked';
                    $color = '#f59e0b';
                } elseif ($coverDays < 7) {
                    $status = 'Understocked';
                    $color = '#ef4444';
                } elseif ($coverDays > 30) {
                    $status = 'Overstocked';
                    $color = '#f59e0b';
                } else {
                    $status = 'Healthy';
                    $color = '#10b981';
                }

                return [
                    'id' => (int) $product->id,
                    'name' => Str::limit($product->name, 24),
                    'stock' => $stock,
                    'units_sold' => $unitsSold,
                    'average_daily_sales' => round($averageDailySales, 2),
                    'cover_days' => round($coverDays, 1),
                    'status' => $status,
                    'color' => $color,
                ];
            })
            ->values();

        $inventoryHealth = [
            'understocked' => $inventoryRecords->whereIn('status', ['Understocked', 'Out of stock'])->count(),
            'healthy' => $inventoryRecords->where('status', 'Healthy')->count(),
            'overstocked' => $inventoryRecords->where('status', 'Overstocked')->count(),
        ];
        $inventoryCurve = $inventoryRecords
            ->sortBy('cover_days')
            ->take(10)
            ->merge($inventoryRecords->sortByDesc('cover_days')->take(10))
            ->unique('id')
            ->sortBy('cover_days')
            ->values();

        $chartData = [
            'sales_labels' => $trendDates->map(fn ($date) => $date->format('D'))->values(),
            'sales_values' => $trendDates
                ->map(fn ($date) => (float) ($dailySales[$date->toDateString()] ?? 0))
                ->values(),
            'payment_labels' => $paymentMix->pluck('method')->values(),
            'payment_values' => $paymentMix->pluck('total')->map(fn ($total) => (float) $total)->values(),
        ];

        $dateFilters = [
            'date_from' => $dateFrom->toDateString(),
            'date_to' => $dateTo->toDateString(),
        ];

        return view('pos_admin.dashboard.index', compact('stats', 'orders', 'cashierPerformance', 'chartData', 'dateFilters', 'inventoryCurve', 'inventoryHealth', 'inventoryWindowDays'));
    }
}
