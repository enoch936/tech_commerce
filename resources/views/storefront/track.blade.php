@extends('layouts.storefront-page')

@section('title', 'Track order — Easy Tech')

@section('content')
<div class="et-auth-wrap" style="width:min(620px,100%)">
  <div class="et-page-head">
    <h1>Track your order</h1>
    <p>Enter your order number and the email used at checkout.</p>
  </div>

  @if ($errors->any())
    <div class="et-alert err" role="alert" aria-live="assertive">
      @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('orders.track.submit') }}" aria-label="Track order">
      @csrf
      <div class="et-fld">
        <label for="order_number">Order number</label>
        <input id="order_number" name="order_number" type="text" value="{{ old('order_number') }}" required maxlength="64" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ET-20261221-XXXXXX">
      </div>
      <div class="et-fld">
        <label for="email">Checkout email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="name@example.com">
      </div>
      <button type="submit" class="btn primary wide">Find order</button>
    </form>
  </div>

  @if ($order)
    @php
      $status = $order['status'] ?? 'pending';
      $currency = $order['currency'] ?? 'ETB';
    @endphp
    <article class="et-card" style="margin-top:20px">
      <div class="et-order-head">
        <div>
          <div class="et-order-num">{{ $order['order_number'] }}</div>
          <div class="et-order-meta">{{ $order['item_count'] }} {{ $order['item_count'] === 1 ? 'item' : 'items' }} · Payment: {{ ucfirst((string) ($order['payment_status'] ?? 'unpaid')) }}</div>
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
        <span class="et-order-meta">Total</span>
        <span class="et-order-total">{{ $currency }} {{ number_format((float) $order['total'], 2) }}</span>
      </div>

      @if (!empty($order['history']))
        <div class="et-timeline">
          @foreach ($order['history'] as $entry)
            <div class="et-timeline-row">
              <span>{{ ucfirst((string) $entry['to_status']) }}@if(!empty($entry['note'])) — {{ $entry['note'] }}@endif</span>
              <span>{{ $entry['created_at'] instanceof \DateTimeInterface ? $entry['created_at']->format('M j, H:i') : (string) ($entry['created_at'] ?? '') }}</span>
            </div>
          @endforeach
        </div>
      @endif
    </article>
  @endif
</div>
@endsection
