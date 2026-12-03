@extends('admin.layouts.app')
@section('title', $company->name)

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
    <h1>{{ $company->name }}</h1>
    <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-secondary">{{ __('company.edit') }}</a>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">{{ __('company.details') }}</span>
    </div>
    <table>
        <tr><td style="color:#64748b;width:200px">{{ __('company.contact_person') }}</td><td>{{ $company->contact_person ?? '—' }}</td></tr>
        <tr><td style="color:#64748b">{{ __('company.phone') }}</td><td>{{ $company->phone ?? '—' }}</td></tr>
        <tr><td style="color:#64748b">{{ __('company.email') }}</td><td>{{ $company->email ?? '—' }}</td></tr>
        <tr><td style="color:#64748b">{{ __('company.status') }}</td><td>
            @if($company->email)
                <span class="badge {{ $company->is_active ? 'badge-green' : 'badge-red' }}">{{ $company->is_active ? __('company.active') : __('company.inactive') }}</span>
            @else
                <span class="badge badge-gray">{{ __('company.no_account') }}</span>
            @endif
        </td></tr>
        <tr><td style="color:#64748b">{{ __('employee.last_login') }}</td><td>{{ $company->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td></tr>
        <tr><td style="color:#64748b">{{ __('company.notes') }}</td><td>{{ $company->notes ?? '—' }}</td></tr>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">{{ __('company.employees') }} ({{ $company->employees->count() }})</span>
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('employee.name') ?? 'Name' }}</th>
                <th>{{ __('employee.email') }}</th>
                <th>{{ __('employee.phone') }}</th>
                <th>{{ __('employee.role') }}</th>
                <th>{{ __('employee.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($company->employees as $employee)
            <tr>
                <td>{{ $employee->id }}</td>
                <td><a href="{{ route('admin.employees.show', $employee) }}">{{ $employee->name }}</a></td>
                <td>{{ $employee->email ?? '—' }}</td>
                <td>{{ $employee->employeeProfile?->phone ?? $employee->phone ?? '—' }}</td>
                <td>{{ $employee->role->label() }}</td>
                <td>
                    <a href="{{ route('admin.employees.show', $employee) }}" class="btn btn-secondary btn-sm">{{ __('employee.profile') }}</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:2rem">{{ __('company.no_employees') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:1rem">
        <a href="{{ route('admin.companies.index') }}" class="btn btn-secondary">{{ __('company.back') }}</a>
    </div>
</div>

<div class="card" style="margin-top:1rem">
    <div class="card-header"><span class="card-title">{{ __('company.extra_orders') }} ({{ $company->extraOrders->count() }})</span></div>
    <table>
        <thead><tr><th>{{ __('company.name') }}</th><th>{{ __('customer.table_name') }}</th><th>{{ __('employee.date') }}</th><th>{{ __('employee.status') }}</th><th>{{ __('company.payout') }}</th></tr></thead>
        <tbody>
            @forelse($company->extraOrders->sortByDesc('scheduled_date') as $order)
            <tr>
                <td><a href="{{ route('admin.extra-auftraege.show', $order) }}">{{ $order->title }}</a></td>
                <td>{{ $order->customer?->name ?? '—' }}</td>
                <td>{{ $order->scheduled_date?->format('d.m.Y') ?? '—' }}</td>
                <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                <td>{{ $order->company_payout !== null ? number_format((float) $order->company_payout, 2).' €' : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:1.5rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card" style="margin-top:1rem">
    <div class="card-header"><span class="card-title">{{ __('company.fix_objects') }} ({{ $company->fixObjects->count() }})</span></div>
    <table>
        <thead><tr><th>{{ __('company.name') }}</th><th>{{ __('customer.table_name') }}</th><th>{{ __('employee.status') }}</th><th>{{ __('company.payout') }}</th></tr></thead>
        <tbody>
            @forelse($company->fixObjects as $object)
            <tr>
                <td><a href="{{ route('admin.fix-objects.show', $object) }}">{{ $object->title }}</a></td>
                <td>{{ $object->customer?->name ?? '—' }}</td>
                <td>
                    @if($object->is_active)
                        <span class="badge badge-green">{{ __('company.active') }}</span>
                    @else
                        <span class="badge badge-red">{{ __('company.inactive') }}</span>
                    @endif
                </td>
                <td>{{ $object->company_payout !== null ? number_format((float) $object->company_payout, 2).' €' : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align:center;color:#94a3b8;padding:1.5rem">{{ __('employee.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
