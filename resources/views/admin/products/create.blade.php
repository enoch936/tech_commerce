@extends('layouts.admin')

@section('title', 'Create product')
@section('heading', 'Create product')

@section('content')
    <x-card title="Product details">
        @include('admin.products.form', [
            'action' => route('admin.products.store'),
            'method' => null,
            'buttonLabel' => 'Create product',
        ])
    </x-card>
@endsection
