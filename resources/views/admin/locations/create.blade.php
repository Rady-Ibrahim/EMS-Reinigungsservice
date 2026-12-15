@extends('admin.layouts.app')
@section('title', __('customer.add_location'))

@section('content')
<h1>{{ __('customer.add_location') }}@if($customer) — {{ $customer->name }}@endif</h1>

<div class="card">
    <form action="{{ $customer ? route('admin.customers.locations.store', $customer) : route('admin.locations.store') }}" method="POST">
        @csrf
        @if($customer)
            <input type="hidden" name="customer_id" value="{{ $customer->id }}">
        @endif
        @include('admin.locations._form', ['location' => null, 'customers' => $customers ?? null])

        <div style="display:flex;gap:.75rem;margin-top:1rem">
            <button type="submit" class="btn btn-primary">{{ __('customer.save') }}</button>
            <a href="{{ $customer ? route('admin.customers.locations.index', $customer) : route('admin.locations.index') }}" class="btn btn-secondary">{{ __('customer.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
