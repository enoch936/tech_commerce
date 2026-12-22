@extends('layouts.storefront-page')

@section('title', ($page->meta_title ?: $page->title).' — Easy Tech')

@section('content')
<article class="et-card" style="max-width:760px;margin-inline:auto">
  <div class="et-page-head">
    <h1>{{ $page->title }}</h1>
  </div>
  <div>
    {!! \App\Support\HtmlSanitizer::cleanRich($page->body) !!}
  </div>
</article>
@endsection
