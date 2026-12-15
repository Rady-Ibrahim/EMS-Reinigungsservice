@extends('admin.layouts.app')
@section('title', __('locations.title'))

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;gap:.75rem;flex-wrap:wrap">
    <h1>{{ __('locations.title') }}</h1>
    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
        <form method="GET" action="{{ route('admin.locations.index') }}" style="display:flex;gap:.5rem;align-items:center">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('messages.search') }}..." style="min-width:240px">
            <button type="submit" class="btn btn-secondary">{{ __('messages.filter') }}</button>
        </form>
        <a href="{{ route('admin.locations.create') }}" class="btn btn-primary">{{ __('customer.add_location') }}</a>
    </div>
</div>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>{{ __('locations.name') }}</th>
                <th>{{ __('messages.customers.title') }}</th>
                <th>{{ __('locations.address') }}</th>
                <th>{{ __('locations.status') }}</th>
                <th>{{ __('customer.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($locations as $loc)
            <tr>
                <td>
                    <strong>{{ $loc->name }}</strong>
                    @if($loc->trashed())<span class="badge badge-red">{{ __('locations.deleted') }}</span>@endif
                </td>
                <td style="color:var(--text-muted)">
                    @if($loc->customer)
                        <a href="{{ route('admin.customers.show', $loc->customer) }}">{{ $loc->customer->name }}</a>
                    @else
                        —
                    @endif
                </td>
                <td style="color:var(--text-muted)">{{ $loc->fullAddress() }}</td>
                <td>
                    @if($loc->is_active)
                        <span class="badge badge-green">{{ __('locations.active') }}</span>
                    @else
                        <span class="badge badge-gray">{{ __('locations.inactive') }}</span>
                    @endif
                </td>
                <td>
                    <div class="actions">
                        <a href="{{ route('admin.locations.show', $loc) }}" class="btn btn-secondary btn-sm">{{ __('customer.details') }}</a>
                        <a href="{{ route('admin.locations.edit', $loc) }}" class="btn btn-secondary btn-sm">{{ __('customer.edit') }}</a>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" style="color:var(--text-faint)">{{ __('customer.no_locations') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pagination">{{ $locations->links() }}</div>
</div>
@endsection
