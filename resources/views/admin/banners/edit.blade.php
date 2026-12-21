@extends('layouts.admin')

@section('title', 'Edit banner')
@section('heading', 'Edit banner')

@section('content')
    <x-card title="Banner details">
        @include('admin.banners.form', [
            'action' => route('admin.banners.update', $banner),
            'method' => 'PUT',
            'buttonLabel' => 'Save changes',
        ])
    </x-card>
@endsection
