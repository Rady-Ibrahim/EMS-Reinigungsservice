@extends('admin.layouts.app')
@section('title', $employee->name)

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem">
    <h1>
        @if($employee->employeeProfile)
        <span class="color-dot" style="background:{{ $employee->employeeProfile->calendar_color }};width:18px;height:18px"></span>
        @endif
        {{ $employee->name }}
    </h1>
    <a href="{{ route('admin.employees.edit', $employee) }}" class="btn btn-secondary">{{ __('employee.edit') }}</a>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem">
    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.account') }}</div>
        <table>
            <tr><td style="color:#64748b;width:130px">{{ __('employee.email') }}</td><td>{{ $employee->email }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.role') }}</td><td><span class="badge badge-gray">{{ $employee->role->label() }}</span></td></tr>
            <tr><td style="color:#64748b">{{ __('employee.locale') }}</td><td>{{ strtoupper($employee->locale) }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.status') }}</td><td>
                @if($employee->is_active)
                    <span class="badge badge-green">{{ __('employee.status_active') }}</span>
                @else
                    <span class="badge badge-red">{{ __('employee.status_inactive') }}</span>
                @endif
            </td></tr>
            <tr><td style="color:#64748b">{{ __('employee.last_login') }}</td><td>{{ $employee->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td></tr>
        </table>
    </div>

    @if($employee->employeeProfile)
    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.profile') }}</div>
        <table>
            <tr><td style="color:#64748b;width:130px">{{ __('employee.employee_number_short') }}</td><td>{{ $employee->employeeProfile->employee_number ?? '—' }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.phone') }}</td><td>{{ $employee->employeeProfile->phone ?? $employee->phone ?? '—' }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.address') }}</td><td>{{ $employee->employeeProfile->address ?? '—' }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.contract_type') }}</td><td>{{ $employee->employeeProfile->contract_type?->label() ?? '—' }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.joined_at') }}</td><td>{{ $employee->employeeProfile->joined_at?->format('d.m.Y') ?? '—' }}</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.hourly_rate') }}</td><td>
                {{ $employee->employeeProfile->getHourlyRateAsFloat() !== null ? number_format($employee->employeeProfile->getHourlyRateAsFloat(), 2).' €/h' : '—' }}
            </td></tr>
            <tr><td style="color:#64748b">{{ __('employee.hourly_cost') }}</td><td>{{ number_format($employee->employeeProfile->getHourlyCostAsFloat(), 2) }} €/h</td></tr>
            <tr><td style="color:#64748b">{{ __('employee.iban') }}</td><td>
                @if($employee->employeeProfile->iban)
                    <span style="font-family:monospace">{{ substr($employee->employeeProfile->iban, 0, 8) }}••••••••••</span>
                @else —
                @endif
            </td></tr>
            <tr><td style="color:#64748b">{{ __('employee.notes') }}</td><td>{{ $employee->employeeProfile->notes ?? '—' }}</td></tr>
        </table>
    </div>
    @endif

    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.company_data') }}</div>
        @if($employee->company)
        <table>
            <tr><td style="color:#64748b;width:110px">{{ __('company.name') }}</td><td>
                <a href="{{ route('admin.companies.show', $employee->company) }}">{{ $employee->company->name }}</a>
            </td></tr>
            <tr><td style="color:#64748b">{{ __('company.contact_person') }}</td><td>{{ $employee->company->contact_person ?? '—' }}</td></tr>
            <tr><td style="color:#64748b">{{ __('company.phone') }}</td><td>{{ $employee->company->phone ?? '—' }}</td></tr>
        </table>
        @else
        <p style="color:#64748b">{{ __('employee.no_company') }}</p>
        @endif
    </div>
</div>

<h2 style="margin:1.5rem 0 .75rem">{{ __('employee.work') }}</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem">
    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.extra_orders') }} ({{ $extraOrders->count() }})</div>
        <table class="mobile-card-table">
            <thead><tr><th>{{ __('employee.customer') }}</th><th>{{ __('employee.date') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
            <tbody>
                @forelse($extraOrders as $order)
                <tr>
                    <td>
                        <a href="{{ route('admin.extra-auftraege.show', $order) }}">{{ $order->title }}</a>
                        <div style="font-size:.8rem;color:#64748b">{{ $order->customer?->name ?? '—' }}</div>
                    </td>
                    <td>{{ $order->scheduled_date?->format('d.m.Y') ?? '—' }}</td>
                    <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                </tr>
                @empty
                <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.fix_objects') }} ({{ $fixAssignments->count() }})</div>
        <table class="mobile-card-table">
            <thead><tr><th>{{ __('employee.name') }}</th><th>{{ __('employee.period') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
            <tbody>
                @forelse($fixAssignments as $assignment)
                <tr>
                    <td>
                        @if($assignment->fixObject)
                        <a href="{{ route('admin.fix-objects.show', $assignment->fixObject) }}">{{ $assignment->fixObject->title }}</a>
                        <div style="font-size:.8rem;color:#64748b">{{ $assignment->fixObject->customer?->name ?? '—' }}</div>
                        @else —
                        @endif
                    </td>
                    <td>{{ $assignment->assigned_from?->format('d.m.Y') ?? '—' }} – {{ $assignment->assigned_until?->format('d.m.Y') ?? '∞' }}</td>
                    <td>
                        @if($assignment->isActiveOn(now()))
                            <span class="badge badge-green">{{ __('employee.status_active') }}</span>
                        @else
                            <span class="badge badge-gray">{{ __('employee.status_inactive') }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.schedule_changes') }} ({{ $scheduleAssignments->count() }})</div>
        <table class="mobile-card-table">
            <thead><tr><th>{{ __('employee.date') }}</th><th>{{ __('employee.name') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
            <tbody>
                @forelse($scheduleAssignments as $assignment)
                <tr>
                    <td>{{ $assignment->schedule?->scheduled_date?->format('d.m.Y') ?? '—' }}</td>
                    <td>
                        {{ $assignment->schedule?->fixObject?->title ?? '—' }}
                        <div style="font-size:.8rem;color:#64748b">{{ $assignment->reason ?? '—' }}</div>
                    </td>
                    <td>{{ $assignment->schedule?->status?->label() ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .75rem">{{ __('employee.time_data') }}</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem">
    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.shifts') }} ({{ $shifts->count() }})</div>
        <table class="mobile-card-table">
            <thead><tr><th>{{ __('employee.date') }}</th><th>{{ __('employee.name') }}</th><th>{{ __('employee.hours') }}</th></tr></thead>
            <tbody>
                @forelse($shifts as $shift)
                <tr>
                    <td>{{ $shift->start_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $shift->title }} <span class="badge badge-gray">{{ $shift->status?->label() }}</span></td>
                    <td>{{ number_format($shift->reportableHours(), 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.time_adjustments') }} ({{ $adjustments->count() }})</div>
        <table class="mobile-card-table">
            <thead><tr><th>{{ __('employee.date') }}</th><th>{{ __('employee.hours') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
            <tbody>
                @forelse($adjustments as $adjustment)
                <tr>
                    <td>{{ $adjustment->requested_start?->format('d.m.Y') ?? '—' }}<div style="font-size:.8rem;color:#64748b">{{ $adjustment->reason ?? '—' }}</div></td>
                    <td>{{ $adjustment->requested_extra_hours ?? '—' }}</td>
                    <td>
                        <a href="{{ route('admin.time-adjustments.show', $adjustment) }}">{{ $adjustment->status?->label() }}</a>
                        @if($adjustment->reviewer)<div style="font-size:.8rem;color:#64748b">{{ $adjustment->reviewer->name }}</div>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.monthly_reports') }} ({{ $monthlyReports->count() }})</div>
        <table class="mobile-card-table">
            <thead><tr><th>{{ __('employee.period') }}</th><th>{{ __('employee.hours') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
            <tbody>
                @forelse($monthlyReports as $report)
                <tr>
                    <td><a href="{{ route('admin.monthly-reports.show', $report) }}">{{ $report->periodLabel() }}</a></td>
                    <td>{{ $report->total_paid_hours }}</td>
                    <td>
                        @if($report->isApproved())
                            <span class="badge badge-green">{{ __('employee.approved') }}</span>
                        @else
                            <span class="badge badge-yellow">{{ __('employee.pending') }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top:1rem">
    <div class="card-title" style="margin-bottom:.75rem">{{ __('employee.audit_log') }}</div>
    <table class="mobile-card-table">
        <thead><tr><th>{{ __('employee.date') }}</th><th>{{ __('employee.name') }}</th><th>{{ __('employee.status') }}</th></tr></thead>
        <tbody>
            @forelse($employee->auditLogs->take(10) as $log)
            <tr>
                <td>{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                <td><a href="{{ route('admin.audit-log.show', $log) }}">{{ $log->event }}</a></td>
                <td>{{ $log->user?->name ?? '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="3" class="mobile-table-empty" style="text-align:center;color:#94a3b8;padding:1rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
