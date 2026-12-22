<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Exceptions\CommerceException;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\OrderStateMachine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends AdminController
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query()->with('items');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from')->toString());
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('order_number', 'like', $term)
                    ->orWhere('customer_email', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term);
            });
        }

        match ($request->string('sort')->toString()) {
            'oldest' => $query->oldest(),
            'total_asc' => $query->orderBy('grand_total')->orderByDesc('id'),
            'total_desc' => $query->orderByDesc('grand_total')->orderByDesc('id'),
            default => $query->latest(),
        };

        $orders = $query->paginate(20)->withQueryString();
        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return view('admin.orders.index', compact('orders', 'statusCounts'));
    }

    public function create()
    {
        $this->authorize('create', Order::class);
        $products = Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'price', 'stock_quantity']);

        return view('admin.orders.create', compact('products'));
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $this->authorize('create', Order::class);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'shipping_total' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $order = DB::transaction(function () use ($data): Order {
            $product = Product::query()->lockForUpdate()->findOrFail((int) $data['product_id']);
            $qty = (int) $data['quantity'];
            $unitPrice = round((float) $product->price, 2);
            $subtotal = round($unitPrice * $qty, 2);
            $shipping = round((float) ($data['shipping_total'] ?? 0), 2);
            $total = round($subtotal + $shipping, 2);

            $order = Order::query()->create([
                'order_number' => $this->orders->generateOrderNumber(),
                'status' => OrderStatus::Pending->value,
                'payment_status' => 'unpaid',
                'fulfillment_status' => 'unfulfilled',
                'currency' => $product->currency ?: 'ETB',
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'tax_total' => 0,
                'shipping_total' => $shipping,
                'grand_total' => $total,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_address_snapshot' => [
                    'address' => $data['address'] ?? 'Walk-in / phone order',
                    'city' => $data['city'] ?? 'Addis Ababa',
                ],
                'notes' => $data['notes'] ?? null,
                'placed_at' => now(),
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_amount' => 0,
                'line_total' => $subtotal,
                'currency' => $product->currency ?: 'ETB',
            ]);

            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'note' => 'Manual order created by admin.',
                'changed_by' => Auth::id(),
            ]);

            $this->audit('order_created_manual', $order, null, ['total' => $total, 'customer_email' => $order->customer_email]);

            return $order;
        });

        return redirect()->route('admin.orders.show', $order)->with('success', 'Manual order created.');
    }

    public function show(mixed $order)
    {
        /** @var Order $order */
        $order = $this->resolve(Order::class, $order);
        $this->authorize('view', $order);

        $order->load(['items', 'payments.transactions', 'refunds', 'shipments', 'statusHistories' => fn ($q) => $q->latest()]);
        $currentStatus = OrderStatus::tryFrom((string) $order->status) ?? OrderStatus::Pending;
        $allowedNext = OrderStateMachine::allowedNext($currentStatus);

        return view('admin.orders.show', [
            'order' => $order,
            'items' => $order->items,
            'currentStatus' => $currentStatus,
            'allowedNext' => $allowedNext,
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, mixed $order): RedirectResponse
    {
        /** @var Order $order */
        $order = $this->resolve(Order::class, $order);
        $this->authorize('updateStatus', $order);

        $target = OrderStatus::from($request->string('status')->toString());

        try {
            $this->orders->transitionStatus($order, $target, $request->input('note'), Auth::id() ? (int) Auth::id() : null);
        } catch (CommerceException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', "Order transitioned to {$target->label()}.");
    }

    public function addShipment(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'carrier' => ['required', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:150'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shipment = Shipment::query()->create([
            'order_id' => $order->id,
            'shipment_number' => 'SHP-'.date('Ymd').'-'.strtoupper(Str::random(6)),
            'carrier' => $data['carrier'],
            'tracking_number' => $data['tracking_number'] ?? null,
            'status' => 'shipped',
            'shipping_cost' => round((float) ($data['shipping_cost'] ?? $order->shipping_total), 2),
            'currency' => $order->currency ?: 'ETB',
            'address_snapshot' => $order->shipping_address_snapshot,
            'shipped_at' => now(),
        ]);

        $this->audit('shipment_created', $order, null, ['shipment_id' => $shipment->id, 'tracking' => $shipment->tracking_number]);

        $current = OrderStatus::tryFrom((string) $order->status);
        if ($current && OrderStateMachine::canTransition($current, OrderStatus::Shipped) && $current !== OrderStatus::Shipped) {
            $this->orders->transitionStatus($order, OrderStatus::Shipped, 'Shipment created: '.$shipment->shipment_number, Auth::id() ? (int) Auth::id() : null);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Shipment recorded.');
    }

    public function refund(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('delete', $order); // Admin only for refunds (Section 0.5 #15).

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.max(0.01, (float) $order->grand_total)],
            'reason' => ['required', 'string', 'max:500'],
            'confirm_refund' => ['accepted'],
        ]);

        $payment = $order->payments()->latest()->first();
        if (! $payment) {
            return back()->withErrors(['refund' => 'No payment record found to refund.']);
        }

        try {
            $this->payments->refund($payment, (float) $data['amount'], $data['reason']);
            $this->audit('order_refunded', $order, null, ['amount' => (float) $data['amount'], 'reason' => $data['reason']]);
        } catch (CommerceException $exception) {
            return back()->withErrors(['refund' => $exception->getMessage()]);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Refund processed through payment gateway.');
    }

    public function addNote(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $order->statusHistories()->create([
            'from_status' => $order->status,
            'to_status' => $order->status,
            'note' => '[Internal] '.$data['note'],
            'changed_by' => Auth::id(),
        ]);
        $this->audit('order_note_added', $order, null, ['note' => $data['note']]);

        return redirect()->route('admin.orders.show', $order)->with('success', 'Internal note added.');
    }

    public function invoice(Order $order)
    {
        $this->authorize('view', $order);
        $order->load(['items', 'payments']);

        return view('admin.orders.invoice', compact('order'));
    }

    public function packingSlip(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items');

        return view('admin.orders.packing-slip', compact('order'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order #', 'Customer', 'Email', 'Status', 'Payment', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total', 'Currency', 'Placed At']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->order_number,
                    $o->customer_name,
                    $o->customer_email,
                    $o->status,
                    $o->payment_status,
                    $o->subtotal,
                    $o->discount_total,
                    $o->shipping_total,
                    $o->tax_total,
                    $o->grand_total,
                    $o->currency,
                    optional($o->placed_at ?? $o->created_at)->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'orders-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
