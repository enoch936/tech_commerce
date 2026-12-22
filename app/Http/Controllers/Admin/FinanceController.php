<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\CsvSanitizer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $status = $request->string('status')->toString();
        $transactions = Payment::query()
            ->with('order')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('payment_number', 'like', $term)
                        ->orWhere('payment_gateway', 'like', $term)
                        ->orWhereHas('order', fn ($order) => $order->where('order_number', 'like', $term));
                });
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('to')->toString()));

        match ($request->string('sort')->toString()) {
            'amount_asc' => $transactions->orderBy('amount')->orderByDesc('id'),
            'amount_desc' => $transactions->orderByDesc('amount')->orderByDesc('id'),
            'oldest' => $transactions->oldest(),
            default => $transactions->latest(),
        };

        $transactions = $transactions->paginate(20)
            ->withQueryString();

        $refunds = Refund::query()->with(['order', 'payment'])->latest()->limit(20)->get();

        $paidOrders = Order::query()->whereIn('status', ['paid', 'processing', 'shipped', 'delivered', 'refunded']);
        $grossSales = (float) (clone $paidOrders)->sum('subtotal');
        $discounts = (float) (clone $paidOrders)->sum('discount_total');
        $shipping = (float) (clone $paidOrders)->sum('shipping_total');
        $tax = (float) (clone $paidOrders)->sum('tax_total');
        $refundTotal = (float) Refund::query()->sum('amount');
        $netRevenue = max(0.0, ($grossSales - $discounts + $shipping + $tax) - $refundTotal);

        return view('admin.finance.index', compact(
            'transactions',
            'refunds',
            'status',
            'grossSales',
            'discounts',
            'shipping',
            'tax',
            'refundTotal',
            'netRevenue',
        ));
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::query()->with('order')->latest()->get();

        return response()->streamDownload(function () use ($payments): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, CsvSanitizer::row(['Payment #', 'Order #', 'Gateway', 'Reference', 'Status', 'Amount', 'Currency', 'Paid At']));
            foreach ($payments as $p) {
                /** @var Order|null $order */
                $order = $p->order;
                fputcsv($out, CsvSanitizer::row([
                    $p->payment_number,
                    $order?->order_number,
                    $p->payment_gateway,
                    $p->gateway_reference,
                    $p->status,
                    $p->amount,
                    $p->currency,
                    optional($p->paid_at ?? $p->created_at)->toIso8601String(),
                ]));
            }
            fclose($out);
        }, 'finance-transactions-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
