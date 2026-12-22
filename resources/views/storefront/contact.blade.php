@extends('layouts.storefront-page')

@section('title', 'Contact us — Easy Tech')

@section('content')
<div class="et-auth-wrap" style="width:min(620px,100%)">
  <div class="et-page-head">
    <h1>Contact Easy Tech</h1>
    <p>Questions about laptops, custom rigs, or an existing order? Send us a note.</p>
  </div>

  @if (session('success'))
    <div class="et-alert ok" role="status">{{ session('success') }}</div>
  @endif

  @if ($errors->any())
    <div class="et-alert err" role="alert">
      @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('contact.submit') }}" aria-label="Contact form">
      @csrf
      <div class="et-fld">
        <label for="name">Full name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255">
      </div>
      <div class="et-fld">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255">
      </div>
      <div class="et-fld">
        <label for="phone">Phone (optional)</label>
        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" maxlength="50">
      </div>
      <div class="et-fld">
        <label for="subject">Subject (optional)</label>
        <input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="150">
      </div>
      <div class="et-fld">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" required maxlength="4000" style="width:100%;padding:12px;border-radius:12px;border:1px solid var(--line,#e6e6ea)">{{ old('message') }}</textarea>
      </div>
      <button type="submit" class="btn primary wide">Send message</button>
    </form>
  </div>
</div>
@endsection
