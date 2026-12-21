@extends('layouts.admin')

@section('title', 'Create banner')
@section('heading', 'Create banner')

@section('content')
    <x-card title="Banner details">
        @include('admin.banners.form', [
            'action' => route('admin.banners.store'),
            'method' => null,
            'buttonLabel' => 'Create banner',
        ])
    </x-card>
@endsection
