@extends('layouts.admin')

@section('title', 'Create category')
@section('heading', 'Create category')

@section('page-actions')
    <x-button type="submit" form="category-form">Create category</x-button>
@endsection

@section('content')
    <x-card title="Category details">
        @include('admin.categories.form', [
            'action' => route('admin.categories.store'),
            'method' => null,
            'buttonLabel' => 'Create category',
        ])
    </x-card>
@endsection
