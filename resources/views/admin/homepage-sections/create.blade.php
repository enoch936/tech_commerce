@extends('layouts.admin')

@section('title', 'Create homepage section')
@section('heading', 'Create homepage section')

@section('page-actions')
    <x-button type="submit" form="homepage-section-form">Create section</x-button>
@endsection

@section('content')
    <x-card title="Section details">
        @include('admin.homepage-sections.form', [
            'action' => route('admin.homepage-sections.store'),
            'method' => null,
            'buttonLabel' => 'Create section',
        ])
    </x-card>
@endsection
