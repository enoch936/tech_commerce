@extends('layouts.storefront-page')

@section('title', 'My orders — Easy Tech')

@section('content')
<div class="et-page-head">
  <h1>My orders</h1>
  <p>View your order history, totals, and delivery progress.</p>
</div>

@if (session('success'))
  <div class="et-alert ok" role="status">{{ session('success') }}</div>
@endif

@if ($errors->any())
  <div class="et-alert err" role="alert">
    @foreach ($errors->all() as $error)
      <div>{{ $error }}</div>
    @endforeach
  </div>
@endif

<div class="et-orders">
  @forelse ($orders as $order)
    @php
      $status = $order['status'] ?? 'pending';
      $currency = $order['currency'] ?? 'ETB';
      $cancellable = in_array($status, ['pending', 'failed'], true);
    @endphp
    <article class="et-card">
      <div class="et-order-head">
        <div>
          <div class="et-order-num">{{ $order['order_number'] }}</div>
          <div class="et-order-meta">
            @php $placedAt = $order['placed_at'] ?? $order['created_at'] ?? null; @endphp
            @if ($placedAt instanceof \DateTimeInterface)
              {{ $placedAt->format('M j, Y H:i') }} ·
            @endif
            {{ $order['item_count'] }} {{ $order['item_count'] === 1 ? 'item' : 'items' }}
          </div>
        </div>
        <span class="et-status {{ $status }}">{{ $order['status_label'] ?? ucfirst($status) }}</span>
      </div>

      <div class="et-order-items">
        @foreach ($order['items'] as $item)
          <div class="et-order-item">
            <span>{{ $item['name'] }} × {{ $item['quantity'] }}</span>
            <span>{{ $currency }} {{ number_format((float) $item['total'], 2) }}</span>
          </div>
        @endforeach
      </div>

      <div class="et-order-foot">
        <div>
          <div class="et-order-meta">
            Subtotal {{ $currency }} {{ number_format((float) $order['subtotal'], 2) }}
            @if(($order['shipping'] ?? 0) > 0) · Delivery {{ $currency }} {{ number_format((float) $order['shipping'], 2) }} @endif
            @if(($order['tax'] ?? 0) > 0) · Tax {{ $currency }} {{ number_format((float) $order['tax'], 2) }} @endif
            @if(($order['discount'] ?? 0) > 0) · Discount −{{ $currency }} {{ number_format((float) $order['discount'], 2) }} @endif
          </div>
          <div class="et-order-total">{{ $currency }} {{ number_format((float) $order['total'], 2) }}</div>
        </div>

        @if ($cancellable)
          <form method="POST" action="{{ route('orders.cancel', $order['id']) }}">
            @csrf
            <button type="submit" class="btn line">Cancel order</button>
          </form>
        @endif
      </div>
    </article>
  @empty
    <div class="et-card et-empty">
      <p>You have not placed any orders yet.</p>
      <a class="btn primary" href="{{ route('home') }}#shop">Browse the shop</a>
    </div>
  @endforelse
</div>

@if ($orders->hasPages())
  <nav class="et-pager" aria-label="Orders pagination">
    @if ($orders->onFirstPage())
      <span>Previous</span>
    @else
      <a href="{{ $orders->previousPageUrl() }}">Previous</a>
    @endif
    <span>Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>
    @if ($orders->hasMorePages())
      <a href="{{ $orders->nextPageUrl() }}">Next</a>
    @else
      <span>Next</span>
    @endif
  </nav>
@endif
@endsection
