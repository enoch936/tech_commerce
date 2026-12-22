@extends('layouts.admin')

@section('title', 'Edit product')
@section('heading', 'Edit product')

@section('page-actions')
    <x-button type="submit" form="product-form">Save changes</x-button>
@endsection

@section('content')
    <x-card title="Product details">
        @include('admin.products.form', [
            'action' => route('admin.products.update', $product),
            'method' => 'PUT',
            'buttonLabel' => 'Save changes',
        ])
    </x-card>
@endsection
