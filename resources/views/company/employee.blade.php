@extends('company.layouts.app')
@section('title', $employee->name)

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
    <h1 style="margin:0">{{ $employee->name }}</h1>
    <a href="{{ route('company.dashboard') }}" class="btn btn-sm">{{ __('company.back') }}</a>
</div>

<div class="grid">
    <div class="card">
        <div class="card-title">{{ __('employee.account') }}</div>
        <table>
            <tr><td class="muted" style="width:140px">{{ __('messages.email') }}</td><td>{{ $employee->email }}</td></tr>
            <tr><td class="muted">{{ __('employee.role') }}</td><td><span class="badge badge-gray">{{ $employee->role->label() }}</span></td></tr>
            <tr><td class="muted">{{ __('employee.status') }}</td><td>
                <span class="badge {{ $employee->is_active ? 'badge-green' : 'badge-red' }}">{{ $employee->is_active ? __('employee.status_active') : __('employee.status_inactive') }}</span>
            </td></tr>
            <tr><td class="muted">{{ __('employee.last_login') }}</td><td>{{ $employee->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td></tr>
        </table>
    </div>

    @if($employee->employeeProfile)
    <div class="card">
        <div class="card-title">{{ __('employee.profile') }}</div>
        <table>
            <tr><td class="muted" style="width:140px">{{ __('employee.employee_number_short') }}</td><td>{{ $employee->employeeProfile->employee_number ?? '—' }}</td></tr>
            <tr><td class="muted">{{ __('employee.phone') }}</td><td>{{ $employee->employeeProfile->phone ?? $employee->phone ?? '—' }}</td></tr>
            <tr><td class="muted">{{ __('employee.address') }}</td><td>{{ $employee->employeeProfile->address ?? '—' }}</td></tr>
            <tr><td class="muted">{{ __('employee.contract_type') }}</td><td>{{ $employee->employeeProfile->contract_type?->label() ?? '—' }}</td></tr>
            <tr><td class="muted">{{ __('employee.joined_at') }}</td><td>{{ $employee->employeeProfile->joined_at?->format('d.m.Y') ?? '—' }}</td></tr>
            <tr><td class="muted">{{ __('employee.hourly_rate') }}</td><td>{{ $employee->employeeProfile->getHourlyRateAsFloat() !== null ? number_format($employee->employeeProfile->getHourlyRateAsFloat(), 2).' €/h' : '—' }}</td></tr>
            <tr><td class="muted">{{ __('employee.iban') }}</td><td>{{ $employee->employeeProfile->iban ? substr($employee->employeeProfile->iban, 0, 8).'••••••••••' : '—' }}</td></tr>
        </table>
    </div>
    @endif
</div>

<h2>{{ __('company_portal.work') }}</h2>

<div class="card">
    <div class="card-title">{{ __('company_portal.extra_orders') }} ({{ $extraOrders->count() }})</div>
    <table>
        <thead><tr><th>{{ __('company_portal.order') }}</th><th>{{ __('employee.customer') }}</th><th>{{ __('employee.date') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
        <tbody>
            @forelse($extraOrders as $order)
            <tr>
                <td data-label="{{ __('company_portal.order') }}">{{ $order->title }}</td>
                <td data-label="{{ __('employee.customer') }}">{{ $order->customer?->name ?? '—' }}</td>
                <td data-label="{{ __('employee.date') }}">{{ $order->scheduled_date?->format('d.m.Y') ?? '—' }}</td>
                <td data-label="{{ __('employee.status') }}"><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:1.5rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-title">{{ __('company_portal.fix_objects') }} ({{ $fixAssignments->count() }})</div>
    <table>
        <thead><tr><th>{{ __('company_portal.object') }}</th><th>{{ __('employee.customer') }}</th><th>{{ __('employee.period') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
        <tbody>
            @forelse($fixAssignments as $assignment)
            <tr>
                <td data-label="{{ __('company_portal.object') }}">{{ $assignment->fixObject?->title ?? '—' }}</td>
                <td data-label="{{ __('employee.customer') }}">{{ $assignment->fixObject?->customer?->name ?? '—' }}</td>
                <td data-label="{{ __('employee.period') }}">{{ $assignment->assigned_from?->format('d.m.Y') ?? '—' }} – {{ $assignment->assigned_until?->format('d.m.Y') ?? '∞' }}</td>
                <td data-label="{{ __('employee.status') }}">
                    <span class="badge {{ $assignment->isActiveOn(now()) ? 'badge-green' : 'badge-gray' }}">{{ $assignment->isActiveOn(now()) ? __('employee.status_active') : __('employee.status_inactive') }}</span>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted" style="text-align:center;padding:1.5rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<h2>{{ __('employee.time_data') }}</h2>
<div class="grid">
    <div class="card">
        <div class="card-title">{{ __('employee.shifts') }} ({{ $shifts->count() }})</div>
        <table>
            <thead><tr><th>{{ __('employee.date') }}</th><th>{{ __('employee.name') }}</th><th>{{ __('employee.hours') }}</th></tr></thead>
            <tbody>
                @forelse($shifts as $shift)
                <tr>
                    <td data-label="{{ __('employee.date') }}">{{ $shift->start_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td data-label="{{ __('employee.name') }}">{{ $shift->title }}</td>
                    <td data-label="{{ __('employee.hours') }}">{{ number_format($shift->reportableHours(), 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="muted" style="text-align:center;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title">{{ __('employee.monthly_reports') }} ({{ $monthlyReports->count() }})</div>
        <table>
            <thead><tr><th>{{ __('employee.period') }}</th><th>{{ __('employee.hours') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
            <tbody>
                @forelse($monthlyReports as $report)
                <tr>
                    <td data-label="{{ __('employee.period') }}">{{ $report->periodLabel() }}</td>
                    <td data-label="{{ __('employee.hours') }}">{{ $report->total_paid_hours }}</td>
                    <td data-label="{{ __('employee.status') }}">
                        <span class="badge {{ $report->isApproved() ? 'badge-green' : 'badge-yellow' }}">{{ $report->isApproved() ? __('employee.approved') : __('employee.pending') }}</span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="muted" style="text-align:center;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
