@extends('layouts.app')
@section('title', 'My Account — AUSHVERA')

@section('content')
<div class="account">
    @include('partials.account-nav')
    <div class="account-main">
        <h1>Profile Overview</h1>
        <p class="sub">Manage your personal information and preferences</p>
        @if(auth()->user()->isStaff())
            <a class="admin-banner" href="{{ route('admin.dashboard') }}"><span><strong>{{ auth()->user()->role === 'super_admin' ? 'Super Admin' : 'Admin' }}</strong> — open the store dashboard</span><span aria-hidden="true">→</span></a>
        @endif
        @include('partials.errors')
        <div class="two" style="align-items:start">
            <form class="panel" method="post" action="{{ route('account.update') }}">
                @csrf @method('PUT')
                <h3>Personal Information</h3>
                <p class="small muted">{{ $user->email }}</p>
                @foreach(['name' => 'Name', 'phone' => 'Mobile number', 'address' => 'Address', 'city' => 'City', 'state' => 'State', 'pincode' => 'PIN code'] as $field => $label)
                    <div class="field"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->$field) }}" @required($field === 'name')></div>
                @endforeach
                <button class="btn" type="submit">Save</button>
            </form>
                <form class="panel" method="post" action="{{ route('account.password') }}">
                    @csrf @method('PUT')
                    <h3>Change Password</h3>
                    <div class="field"><label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required></div>
                    <div class="field"><label for="password">New password</label><input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required></div>
                    <div class="field"><label for="password_confirmation">Repeat new password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></div>
                    <button class="btn btn-line" type="submit">Update password</button>
                </form>
        </div>
        <div class="panel" id="orders" style="margin-top:28px">
            <h3>My orders</h3>
            @if($orders->isEmpty())
                <p class="muted">No orders yet. <a href="{{ route('products') }}">Start shopping</a></p>
            @else
                <div class="scroll"><table class="table">
                    <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}">#{{ $order->id }}</a></td>
                            <td>{{ $order->created_at->format('d M Y') }}</td>
                            <td>{{ $order->items->sum('quantity') }}</td>
                            <td>₹{{ number_format($order->total_amount, 2) }}</td>
                            <td><span class="pill">{{ $order->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </div>
    </div>
</div>
@endsection
