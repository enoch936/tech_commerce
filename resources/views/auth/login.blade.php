@extends('layouts.storefront-page')

@section('title', 'Sign in — Easy Tech')

@section('content')
<div class="et-auth-wrap">
  <div class="et-page-head">
    <h1>Sign in</h1>
    <p>Access your orders, saved bag, and account.</p>
  </div>

  @if ($errors->any())
    <div class="et-alert err" role="alert" aria-live="assertive">
      We could not verify those credentials. Please check your email and password.
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('login.store') }}" aria-label="Sign in">
      @csrf
      <div class="et-fld">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" maxlength="255" placeholder="name@example.com">
      </div>

      <div class="et-fld">
        <label for="password">Password</label>
        <div class="et-pw-row">
          <input id="password" name="password" type="password" required autocomplete="current-password" maxlength="255">
          <button type="button" class="et-pw-toggle" data-toggle-pw="password" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
      </div>

      <label class="et-check" for="remember">
        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
        Keep me signed in
      </label>

      <button type="submit" class="btn primary wide">Sign in</button>
    </form>
    <p class="et-alt-link"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
  </div>

  <p class="et-alt-link">New to Easy Tech? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
