@extends('layouts.admin')
@section('title','Create manual order')
@section('heading','Create manual order')
@section('page-actions')
    <x-button type="submit" form="manual-order-form">Create order</x-button>
@endsection
@section('content')
<x-card title="Walk-in or phone order">
<form id="manual-order-form" method="POST" action="{{ route('admin.orders.storeManual') }}" class="grid grid-cols-1 gap-5 sm:grid-cols-2">@csrf
<x-input name="customer_name" label="Customer name" required/><x-input name="customer_email" label="Email" type="email" required/><x-input name="customer_phone" label="Phone"/><x-input name="city" label="City" value="Addis Ababa"/>
<x-select name="product_id" label="Product" :options="$products->mapWithKeys(fn($p)=>[$p->id=>$p->name.' — '.$p->sku])" required/>
<x-input name="quantity" label="Quantity" type="number" value="1" required/><x-input name="shipping_total" label="Shipping fee" type="number" value="0"/>
<div class="sm:col-span-2"><textarea name="address" rows="3" class="w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800" placeholder="Address"></textarea></div>
<div class="sm:col-span-2"><textarea name="notes" rows="3" class="w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800" placeholder="Internal notes"></textarea></div>
<div class="sm:col-span-2"><x-button type="submit">Create order</x-button></div>
</form></x-card>
@endsection
