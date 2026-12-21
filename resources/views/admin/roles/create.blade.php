@extends('layouts.admin')

@section('title', 'Create role')
@section('heading', 'Create role')

@section('content')
    <x-card title="Role details">
        @include('admin.roles.form', [
            'action' => route('admin.roles.store'),
            'method' => null,
            'buttonLabel' => 'Create role',
        ])
    </x-card>
@endsection
