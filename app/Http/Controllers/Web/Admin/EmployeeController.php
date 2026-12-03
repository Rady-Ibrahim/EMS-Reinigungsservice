<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Employee\StoreEmployeeRequest;
use App\Http\Requests\Admin\Employee\UpdateEmployeeRequest;
use App\Models\EmployeeShift;
use App\Models\ExtraAuftrag;
use App\Models\FixObjectAssignment;
use App\Models\FixObjectScheduleAssignment;
use App\Models\TimeAdjustmentRequest;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $service)
    {
    }

    public function index(): View
    {
        $employees = $this->service->paginate();
        return view('admin.employees.index', compact('employees'));
    }

    public function create(): View
    {
        $companies = \App\Models\Company::orderBy('name')->get(['id', 'name']);

        return view('admin.employees.create', compact('companies'));
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());
        return redirect()->route('admin.employees.index')
                         ->with('success', __('messages.success'));
    }

    public function show(User $employee): View
    {
        // Security: only non-admin users are "employees"
        abort_if($employee->isAdministrator(), 404);

        $employee->load(['employeeProfile', 'company', 'auditLogs.user']);

        $extraOrders = ExtraAuftrag::forEmployee($employee->id)
            ->with(['customer:id,name', 'company:id,name'])
            ->latest('scheduled_date')
            ->limit(10)
            ->get();

        $fixAssignments = FixObjectAssignment::forEmployee($employee->id)
            ->with('fixObject.customer:id,name')
            ->latest('assigned_from')
            ->get();

        $scheduleAssignments = FixObjectScheduleAssignment::forUser($employee->id)
            ->with('schedule.fixObject.customer:id,name')
            ->latest('id')
            ->limit(10)
            ->get();

        $shifts = EmployeeShift::forEmployee($employee->id)
            ->latest('start_at')
            ->limit(10)
            ->get();

        $adjustments = TimeAdjustmentRequest::forEmployee($employee->id)
            ->with('reviewer:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $monthlyReports = $employee->monthlyReports()
            ->latest('year')
            ->latest('month')
            ->limit(12)
            ->get();

        return view('admin.employees.show', compact(
            'employee',
            'extraOrders',
            'fixAssignments',
            'scheduleAssignments',
            'shifts',
            'adjustments',
            'monthlyReports'
        ));
    }

    public function edit(User $employee): View
    {
        abort_if($employee->isAdministrator(), 404);
        $employee->load('employeeProfile');
        $companies = \App\Models\Company::orderBy('name')->get(['id', 'name']);
        return view('admin.employees.edit', compact('employee', 'companies'));
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        abort_if($employee->isAdministrator(), 404);
        $this->service->update($employee, $request->validated());
        return redirect()->route('admin.employees.show', $employee)
                         ->with('success', __('messages.success'));
    }

    public function destroy(User $employee): RedirectResponse
    {
        abort_if($employee->isAdministrator(), 404);
        $this->service->delete($employee);
        return redirect()->route('admin.employees.index')
                         ->with('success', __('messages.employees.deleted'));
    }
}
