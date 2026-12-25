@extends('layouts.storefront')

@section('content')
@include('home.partials.header')

<main id="top">
@include('home.partials.hero')
@include('home.partials.fleet')
@include('home.partials.story')
@include('home.partials.cats')
@include('home.partials.shop')
@include('home.partials.services')
@include('home.partials.cta')
</main>

@include('home.partials.footer')
@include('home.partials.layers')
@include('home.partials.bottom-nav')
@endsection
