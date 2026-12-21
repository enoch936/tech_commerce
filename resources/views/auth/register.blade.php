@extends('layouts.storefront-page')

@section('title', 'Create account — Easy Tech')

@section('content')
<div class="et-auth-wrap">
  <div class="et-page-head">
    <h1>Create account</h1>
    <p>Track orders, keep your bag synced, and check out faster.</p>
  </div>

  @if ($errors->any())
    <div class="et-alert err" role="alert" aria-live="assertive">
      @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('register.store') }}" aria-label="Create account">
      @csrf
      <div class="et-fld">
        <label for="name">Full name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" maxlength="255" placeholder="Your full name">
      </div>

      <div class="et-fld">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" maxlength="255" placeholder="name@example.com">
      </div>

      <div class="et-fld">
        <label for="password">Password</label>
        <div class="et-pw-row">
          <input id="password" name="password" type="password" required minlength="10" maxlength="255" autocomplete="new-password" aria-describedby="pwHelp">
          <button type="button" class="et-pw-toggle" data-toggle-pw="password" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        <span id="pwHelp" class="et-hint">At least 10 characters with uppercase, lowercase, and a number.</span>
      </div>

      <div class="et-fld">
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="10" maxlength="255" autocomplete="new-password">
      </div>

      <button type="submit" class="btn primary wide">Create account</button>
    </form>
  </div>

  <p class="et-alt-link">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
@endsection
