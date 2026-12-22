@extends('layouts.storefront-page')

@section('title', 'Set new password — Easy Tech')

@section('content')
<div class="et-auth-wrap">
  <div class="et-page-head">
    <h1>Set a new password</h1>
    <p>Choose a strong password with at least 10 characters, upper and lower case letters, and numbers.</p>
  </div>

  @if ($errors->any())
    <div class="et-alert err" role="alert" aria-live="assertive">
      {{ $errors->first() }}
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('password.update') }}" aria-label="Reset password">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">

      <div class="et-fld">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" maxlength="255">
      </div>

      <div class="et-fld">
        <label for="password">New password</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" minlength="10" maxlength="255">
      </div>

      <div class="et-fld">
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" minlength="10" maxlength="255">
      </div>

      <button type="submit" class="btn primary wide">Reset password</button>
    </form>
  </div>
</div>
@endsection
