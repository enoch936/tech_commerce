@extends('layouts.admin')

@section('title', 'Edit category')
@section('heading', 'Edit category')

@section('content')
    <x-card title="Category details">
        @include('admin.categories.form', [
            'action' => route('admin.categories.update', $category),
            'method' => 'PUT',
            'buttonLabel' => 'Save changes',
        ])
    </x-card>
@endsection
