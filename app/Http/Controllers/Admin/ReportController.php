<?php

namespace App\Http\Controllers\Admin;

use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Support\CsvSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $paidStatuses = ['paid', 'processing', 'shipped', 'delivered'];

        $bestSellers = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', $paidStatuses)
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as units'), DB::raw('SUM(order_items.line_total) as revenue'))
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $lowStock = Inventory::query()
            ->with('product')
            ->whereColumn('quantity', '<=', 'low_stock_threshold')
            ->orderBy('quantity')
            ->limit(20)
            ->get();

        $topCustomers = User::query()
            ->withCount('orders')
            ->withSum('orders as total_spend', 'grand_total')
            ->whereHas('orders')
            ->orderByDesc('total_spend')
            ->limit(10)
            ->get();

        $coupons = Coupon::query()->orderByDesc('used_count')->limit(15)->get();
        $refunds = Refund::query()->with('order')->latest()->limit(15)->get();

        $recentOrders = Order::query()->whereIn('status', $paidStatuses)->latest()->limit(100)->get(['created_at', 'grand_total', 'discount_total', 'shipping_total']);
        $byDay = [];
        foreach ($recentOrders as $order) {
            $day = optional($order->created_at)->toDateString() ?? 'unknown';
            if (! isset($byDay[$day])) {
                $byDay[$day] = ['orders' => 0, 'revenue' => 0.0, 'discounts' => 0.0, 'shipping' => 0.0];
            }
            $byDay[$day]['orders']++;
            $byDay[$day]['revenue'] += (float) $order->grand_total;
            $byDay[$day]['discounts'] += (float) $order->discount_total;
            $byDay[$day]['shipping'] += (float) $order->shipping_total;
        }
        krsort($byDay);

        return view('admin.reports.index', compact('bestSellers', 'lowStock', 'topCustomers', 'coupons', 'refunds', 'byDay'));
    }

    public function exportCsv(string $type): StreamedResponse
    {
        $this->authorize('viewAny', Payment::class);

        $safeType = match ($type) {
            'low-stock', 'sales', 'orders' => $type,
            default => abort(404),
        };

        return response()->streamDownload(function () use ($safeType): void {
            $out = fopen('php://output', 'w');

            if ($safeType === 'low-stock') {
                fputcsv($out, CsvSanitizer::row(['Product', 'SKU', 'Available', 'Reserved', 'Threshold']));
                foreach (Inventory::query()->with('product')->whereColumn('quantity', '<=', 'low_stock_threshold')->get() as $inv) {
                    /** @var Product|null $product */
                    $product = $inv->product;
                    fputcsv($out, CsvSanitizer::row([$product?->name, $inv->sku, $inv->quantity, $inv->reserved, $inv->low_stock_threshold]));
                }
            } else {
                fputcsv($out, CsvSanitizer::row(['Order #', 'Date', 'Status', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total']));
                foreach (Order::query()->latest()->get() as $o) {
                    fputcsv($out, CsvSanitizer::row([$o->order_number, optional($o->created_at)->toDateString(), $o->status, $o->subtotal, $o->discount_total, $o->shipping_total, $o->tax_total, $o->grand_total]));
                }
            }

            fclose($out);
        }, "report-{$safeType}-".date('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
