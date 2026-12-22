@extends('layouts.storefront-page')

@section('title', 'Confirm password — Easy Tech')

@section('content')
<div class="et-auth-wrap">
  <div class="et-page-head">
    <h1>Confirm password</h1>
    <p>Please re-enter your password to continue with this sensitive action.</p>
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
    <form method="POST" action="{{ route('password.confirm.store') }}" aria-label="Confirm password">
      @csrf
      <div class="et-fld">
        <label for="password">Password</label>
        <div class="et-pw-row">
          <input id="password" name="password" type="password" required autocomplete="current-password" autofocus maxlength="255">
          <button type="button" class="et-pw-toggle" data-toggle-pw="password" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
      </div>

      <button type="submit" class="btn primary wide">Confirm password</button>
    </form>
  </div>

  <p class="et-alt-link"><a href="{{ url()->previous() }}">Cancel and go back</a></p>
</div>
@endsection
