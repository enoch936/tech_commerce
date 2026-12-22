@extends('layouts.admin')

@section('title', 'Edit role')
@section('heading', 'Edit role')

@section('page-actions')
    <x-button type="submit" form="role-form">Save changes</x-button>
@endsection

@section('content')
    <x-card title="Role details">
        @include('admin.roles.form', [
            'action' => route('admin.roles.update', $role),
            'method' => 'PUT',
            'buttonLabel' => 'Save changes',
        ])
    </x-card>
@endsection
