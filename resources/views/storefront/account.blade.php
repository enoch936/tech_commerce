@extends('layouts.storefront-page')

@section('title', 'My account — Easy Tech')

@section('content')
<div class="et-page-head">
  <h1>My account</h1>
  <p>Manage your profile, password, saved addresses, and wishlist.</p>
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

<div class="et-orders" style="display:grid;gap:20px">
  <section class="et-card">
    <h2 style="margin-bottom:12px">Profile ({{ $ordersCount }} {{ $ordersCount === 1 ? 'order' : 'orders' }})</h2>
    <form method="POST" action="{{ route('account.profile') }}">
      @csrf
      @method('PATCH')
      <div class="et-fld">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255">
      </div>
      <div class="et-fld">
        <label for="phone">Phone</label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" maxlength="50">
      </div>
      <button type="submit" class="btn primary">Save profile</button>
    </form>
  </section>

  <section class="et-card">
    <h2 style="margin-bottom:12px">Change password</h2>
    <form method="POST" action="{{ route('account.password') }}">
      @csrf
      @method('PATCH')
      <div class="et-fld">
        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
      </div>
      <div class="et-fld">
        <label for="password">New password</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" minlength="10">
      </div>
      <div class="et-fld">
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" minlength="10">
      </div>
      <button type="submit" class="btn primary">Update password</button>
    </form>
  </section>

  <section class="et-card">
    <h2 style="margin-bottom:12px">Saved addresses</h2>
    @forelse ($addresses as $address)
      <div class="et-order-item" style="align-items:center;padding:8px 0">
        <span>{{ $address->label ?: 'Address' }} — {{ $address->recipient_name }}, {{ $address->line1 }}, {{ $address->city }}</span>
        <form method="POST" action="{{ route('account.addresses.destroy', $address) }}">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn line">Remove</button>
        </form>
      </div>
    @empty
      <p>No saved addresses yet.</p>
    @endforelse
  </section>

  <section class="et-card">
    <h2 style="margin-bottom:12px">Saved wishlist</h2>
    @forelse ($wishlistItems as $item)
      <div class="et-order-item">
        <span>{{ $item->product?->name ?: 'Product #'.$item->product_id }}</span>
      </div>
    @empty
      <p>Your wishlist is empty.</p>
    @endforelse
  </section>
</div>
@endsection
