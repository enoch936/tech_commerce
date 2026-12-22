@extends('layouts.storefront-page')

@section('title', 'Forgot password — Easy Tech')

@section('content')
<div class="et-auth-wrap">
  <div class="et-page-head">
    <h1>Reset your password</h1>
    <p>Enter your account email and we will send you a password reset link.</p>
  </div>

  @if (session('status'))
    <div class="et-alert ok" role="status">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="et-alert err" role="alert" aria-live="assertive">
      {{ $errors->first() }}
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('password.email') }}" aria-label="Request password reset">
      @csrf
      <div class="et-fld">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus maxlength="255" placeholder="name@example.com">
      </div>

      <button type="submit" class="btn primary wide">Send reset link</button>
    </form>
  </div>

  <p class="et-alt-link"><a href="{{ route('login') }}">Back to sign in</a></p>
</div>
@endsection
