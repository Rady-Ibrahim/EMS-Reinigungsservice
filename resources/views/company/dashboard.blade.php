@extends('company.layouts.app')
@section('title', __('company_portal.dashboard'))

@section('content')
<h1>{{ __('company_portal.welcome', ['name' => $company->name]) }}</h1>

<div class="grid">
    <div class="card">
        <div class="stat">{{ $employees->count() }}</div>
        <div class="stat-label">{{ __('company.employees') }}</div>
    </div>
    <div class="card">
        <div class="stat">{{ $openOrders }}</div>
        <div class="stat-label">{{ __('company_portal.open_orders') }}</div>
    </div>
    <div class="card">
        <div class="stat">{{ $activeObjects }}</div>
        <div class="stat-label">{{ __('company_portal.active_objects') }}</div>
    </div>
    <div class="card">
        <div class="stat" style="font-size:1rem;margin-top:.3rem">{{ $company->last_login_at?->format('d.m.Y H:i') ?? '—' }}</div>
        <div class="stat-label">{{ __('employee.last_login') }}</div>
    </div>
</div>

<div class="card" style="margin-top:1rem">
    <div class="card-title">{{ __('company.employees') }} ({{ $employees->count() }})</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('employee.name') }}</th>
                <th>{{ __('employee.role') }}</th>
                <th>{{ __('employee.employee_number_short') }}</th>
                <th>{{ __('employee.phone') }}</th>
                <th>{{ __('employee.contract_type') }}</th>
                <th>{{ __('employee.joined_at') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $employee)
            <tr>
                <td data-label="{{ __('employee.name') }}">{{ $employee->name }}</td>
                <td data-label="{{ __('employee.role') }}"><span class="badge badge-gray">{{ $employee->role->label() }}</span></td>
                <td data-label="{{ __('employee.employee_number_short') }}">{{ $employee->employeeProfile?->employee_number ?? '—' }}</td>
                <td data-label="{{ __('employee.phone') }}">{{ $employee->employeeProfile?->phone ?? $employee->phone ?? '—' }}</td>
                <td data-label="{{ __('employee.contract_type') }}">{{ $employee->employeeProfile?->contract_type?->label() ?? '—' }}</td>
                <td data-label="{{ __('employee.joined_at') }}">{{ $employee->employeeProfile?->joined_at?->format('d.m.Y') ?? '—' }}</td>
                <td><a href="{{ route('company.employees.show', $employee) }}" class="btn btn-sm">{{ __('company_portal.details') }}</a></td>
            </tr>
            @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:1.5rem">{{ __('company.no_employees') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h2>{{ __('company_portal.work') }}</h2>

<div class="card">
    <div class="card-title">{{ __('company_portal.extra_orders') }} ({{ $extraOrders->count() }})</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('company_portal.order') }}</th>
                <th>{{ __('employee.customer') }}</th>
                <th>{{ __('employee.date') }}</th>
                <th>{{ __('company.employees') }}</th>
                <th>{{ __('employee.status') }}</th>
                <th>{{ __('company.payout') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($extraOrders as $order)
            <tr>
                <td data-label="{{ __('company_portal.order') }}">{{ $order->title }}</td>
                <td data-label="{{ __('employee.customer') }}">{{ $order->customer?->name ?? '—' }}</td>
                <td data-label="{{ __('employee.date') }}">{{ $order->scheduled_date?->format('d.m.Y') ?? '—' }}</td>
                <td data-label="{{ __('company.employees') }}">{{ $order->assignees->pluck('user.name')->filter()->join(', ') ?: '—' }}</td>
                <td data-label="{{ __('employee.status') }}"><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                <td data-label="{{ __('company.payout') }}">{{ $order->company_payout !== null ? number_format((float) $order->company_payout, 2).' €' : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:1.5rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-title">{{ __('company_portal.fix_objects') }} ({{ $fixObjects->count() }})</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('company_portal.object') }}</th>
                <th>{{ __('employee.customer') }}</th>
                <th>{{ __('company.employees') }}</th>
                <th>{{ __('employee.status') }}</th>
                <th>{{ __('company.payout') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($fixObjects as $object)
            <tr>
                <td data-label="{{ __('company_portal.object') }}">{{ $object->title }}</td>
                <td data-label="{{ __('employee.customer') }}">{{ $object->customer?->name ?? '—' }}</td>
                <td data-label="{{ __('company.employees') }}">{{ $object->assignments->pluck('user.name')->filter()->join(', ') ?: '—' }}</td>
                <td data-label="{{ __('employee.status') }}">
                    @if($object->is_active)
                        <span class="badge badge-green">{{ __('employee.status_active') }}</span>
                    @else
                        <span class="badge badge-gray">{{ __('employee.status_inactive') }}</span>
                    @endif
                </td>
                <td data-label="{{ __('company.payout') }}">{{ $object->company_payout !== null ? number_format((float) $object->company_payout, 2).' €' : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:1.5rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
