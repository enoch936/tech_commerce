@extends('layouts.storefront-page')

@section('title', 'Two-factor verification — Easy Tech')

@section('content')
<div class="et-auth-wrap">
  <div class="et-page-head">
    <h1>Two-factor verification</h1>
    <p>Enter the 6-digit code from your authenticator app, or use a recovery code.</p>
  </div>

  @if ($errors->any())
    <div class="et-alert err" role="alert" aria-live="assertive">
      {{ $errors->first() }}
    </div>
  @endif

  <div class="et-card">
    <form method="POST" action="{{ route('two-factor.challenge.store') }}" aria-label="Two-factor verification">
      @csrf
      <div class="et-fld">
        <label for="code">Authenticator code</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="16" placeholder="123456" autofocus>
      </div>

      <div class="et-fld">
        <label for="recovery_code">Or recovery code</label>
        <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" maxlength="32" placeholder="XXXXX-XXXXX">
      </div>

      <button type="submit" class="btn primary wide">Verify and sign in</button>
    </form>
  </div>

  <p class="et-alt-link"><a href="{{ route('login') }}">Back to sign in</a></p>
</div>
@endsection
