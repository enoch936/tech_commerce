<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Support\CatalogCache;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $requestedRange = $request->query('range', '30d');
        $range = is_string($requestedRange) && in_array($requestedRange, ['today', '7d', '30d', 'month', 'custom'], true)
            ? $requestedRange
            : '30d';
        [$start, $end, $prevStart, $prevEnd, $rangeLabel] = $this->resolveRange($range, $request);

        $cacheKey = 'admin_dashboard:v'.CatalogCache::dashboardVersion().':'.md5($range.'|'.$start->toDateString().'|'.$end->toDateString());
        $stats = Cache::remember($cacheKey, now()->addSeconds(30), function () use ($start, $end, $prevStart, $prevEnd): array {
            $paidStatuses = ['paid', 'processing', 'shipped', 'delivered'];
            $grossStatuses = ['paid', 'processing', 'shipped', 'delivered', 'refunded'];

            $currentPaid = Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereBetween('created_at', [$start, $end]);
            $currentGross = Order::query()
                ->whereIn('status', $grossStatuses)
                ->whereBetween('created_at', [$start, $end]);
            $prevPaid = Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereBetween('created_at', [$prevStart, $prevEnd]);

            $grossSales = (float) (clone $currentGross)->sum('grand_total');
            $prevGross = (float) (clone $prevPaid)->sum('grand_total');
            $discounts = (float) (clone $currentPaid)->sum('discount_total');
            $shipping = (float) (clone $currentPaid)->sum('shipping_total');
            $tax = (float) (clone $currentPaid)->sum('tax_total');
            $refunds = (float) Refund::query()->whereBetween('created_at', [$start, $end])->sum('amount');
            $netRevenue = max(0.0, $grossSales - $refunds);
            $paidCount = (clone $currentPaid)->count();
            $ordersCount = Order::query()->whereBetween('created_at', [$start, $end])->count();
            $prevOrdersCount = Order::query()->whereBetween('created_at', [$prevStart, $prevEnd])->count();
            $aov = $paidCount > 0 ? round($grossSales / $paidCount, 2) : 0.0;
            $newCustomers = User::query()->whereBetween('created_at', [$start, $end])->count();

            $todayRevenue = (float) Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereDate('created_at', now()->toDateString())
                ->sum('grand_total');
            $monthRevenue = (float) Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->sum('grand_total');
            $totalRevenue = (float) Order::query()
                ->whereIn('status', $paidStatuses)
                ->sum('grand_total');

            $ordersByStatus = Order::query()
                ->select('status', DB::raw('COUNT(*) as aggregate'))
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->all();

            $paymentSplit = Payment::query()
                ->select('payment_gateway', DB::raw('COUNT(*) as aggregate'))
                ->whereBetween('created_at', [$start, $end])
                ->groupBy('payment_gateway')
                ->pluck('aggregate', 'payment_gateway')
                ->all();

            $salesByCategory = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->join('categories', 'categories.id', '=', 'products.category_id')
                ->whereIn('orders.status', $paidStatuses)
                ->whereBetween('orders.created_at', [$start, $end])
                ->select('categories.name as category', DB::raw('SUM(order_items.line_total) as total'))
                ->groupBy('categories.name')
                ->orderByDesc('total')
                ->limit(6)
                ->get()
                ->all();

            $topProducts = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.status', $paidStatuses)
                ->whereBetween('orders.created_at', [$start, $end])
                ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as units'), DB::raw('SUM(order_items.line_total) as revenue'))
                ->groupBy('order_items.product_name')
                ->orderByDesc('revenue')
                ->limit(5)
                ->get()
                ->all();

            $dailySeries = [];
            $dailyOrders = [];
            $dailyNet = [];
            $dailyAov = [];
            $cursor = $start->copy()->startOfDay();
            $endDay = $end->copy()->startOfDay();
            while ($cursor->lte($endDay)) {
                $key = $cursor->toDateString();
                $dailySeries[$key] = 0.0;
                $dailyOrders[$key] = 0;
                $dailyNet[$key] = 0.0;
                $dailyAov[$key] = 0.0;
                $cursor->addDay();
            }

            $rows = Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereBetween('created_at', [$start, $end])
                ->selectRaw('DATE(created_at) as sales_date, SUM(grand_total) as total, COUNT(*) as orders_cnt')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->toBase()
                ->get();

            foreach ($rows as $row) {
                $day = (string) $row->sales_date;
                if (array_key_exists($day, $dailySeries)) {
                    $dayTotal = round((float) $row->total, 2);
                    $dayCount = (int) $row->orders_cnt;
                    $dailySeries[$day] = $dayTotal;
                    $dailyOrders[$day] = $dayCount;
                    $dailyNet[$day] = $dayTotal;
                    $dailyAov[$day] = $dayCount > 0 ? round($dayTotal / $dayCount, 2) : 0.0;
                }
            }

            $refundRows = Refund::query()
                ->whereBetween('created_at', [$start, $end])
                ->selectRaw('DATE(created_at) as refund_date, SUM(amount) as total')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->toBase()
                ->get();

            foreach ($refundRows as $refundRow) {
                $day = (string) $refundRow->refund_date;
                if (array_key_exists($day, $dailyNet)) {
                    $dailyNet[$day] = max(0.0, round($dailyNet[$day] - (float) $refundRow->total, 2));
                }
            }

            return [
                'gross_sales' => round($grossSales, 2),
                'gross_delta' => $this->percentChange($grossSales, $prevGross),
                'net_revenue' => round($netRevenue, 2),
                'discounts' => round($discounts, 2),
                'shipping' => round($shipping, 2),
                'tax' => round($tax, 2),
                'refunds' => round($refunds, 2),
                'orders_count' => $ordersCount,
                'orders_delta' => $this->percentChange((float) $ordersCount, (float) $prevOrdersCount),
                'aov' => $aov,
                'new_customers' => $newCustomers,
                'revenue_today' => round($todayRevenue, 2),
                'revenue_month' => round($monthRevenue, 2),
                'revenue_total' => round($totalRevenue, 2),
                'orders_by_status' => $ordersByStatus,
                'payment_split' => $paymentSplit,
                'sales_by_category' => $salesByCategory,
                'top_products' => $topProducts,
                'daily_labels' => array_keys($dailySeries),
                'daily_values' => array_values($dailySeries),
                'daily_orders' => array_values($dailyOrders),
                'daily_net' => array_values($dailyNet),
                'daily_aov' => array_values($dailyAov),
            ];
        });

        $counts = [
            'products' => Product::count(),
            'categories' => Category::count(),
            'orders' => Order::count(),
            'users' => User::count(),
        ];

        $recentOrders = Order::query()->latest()->limit(6)->get();
        $lowStock = Inventory::query()
            ->with('product')
            ->whereColumn('quantity', '<=', 'low_stock_threshold')
            ->orderBy('quantity')
            ->limit(6)
            ->get();
        $pendingPayments = Payment::query()->with('order')->where('status', 'pending')->latest()->limit(5)->get();
        $failedPayments = Payment::query()->with('order')->where('status', 'failed')->latest()->limit(5)->get();
        $recentActivity = $request->user()?->can('viewAny', AuditLog::class)
            ? AuditLog::query()->with('user')->latest()->limit(8)->get()
            : collect();

        return view('admin.dashboard', [
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'counts' => $counts,
            'stats' => $stats,
            'revenue' => (float) data_get($stats, 'gross_sales', 0),
            'recentOrders' => $recentOrders,
            'lowStock' => $lowStock,
            'pendingPayments' => $pendingPayments,
            'failedPayments' => $failedPayments,
            'recentActivity' => $recentActivity,
            'badges' => self::sidebarBadges(),
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon, 4: string}
     */
    private function resolveRange(string $range, Request $request): array
    {
        $end = now()->endOfDay();

        return match ($range) {
            'today' => [now()->startOfDay(), $end, now()->subDay()->startOfDay(), now()->subDay()->endOfDay(), 'Today'],
            '7d' => [now()->subDays(6)->startOfDay(), $end, now()->subDays(13)->startOfDay(), now()->subDays(7)->endOfDay(), 'Last 7 days'],
            'month' => [now()->startOfMonth(), $end, now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth(), 'This month'],
            'custom' => $this->customRange($request),
            default => [now()->subDays(29)->startOfDay(), $end, now()->subDays(59)->startOfDay(), now()->subDays(30)->endOfDay(), 'Last 30 days'],
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon, 4: string}
     */
    private function customRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        $start = is_string($from) && $from !== ''
            ? Carbon::parse($from)->startOfDay()
            : now()->subDays(29)->startOfDay();
        $end = is_string($to) && $to !== ''
            ? Carbon::parse($to)->endOfDay()
            : now()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $days = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        if ($days > 366) {
            throw ValidationException::withMessages([
                'to' => 'Choose a custom reporting period of 366 days or less.',
            ]);
        }

        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();

        return [$start, $end, $prevStart, $prevEnd, $start->format('M j').' – '.$end->format('M j')];
    }

    private function percentChange(float $current, float $previous): float
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
