@extends('layouts.admin')

@section('title', 'Edit homepage section')
@section('heading', 'Edit homepage section')

@section('content')
    <x-card title="Section details">
        @include('admin.homepage-sections.form', [
            'action' => route('admin.homepage-sections.update', $section),
            'method' => 'PUT',
            'buttonLabel' => 'Save changes',
        ])
    </x-card>
@endsection
