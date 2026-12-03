<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\EmployeeShift;
use App\Models\ExtraAuftrag;
use App\Models\FixObject;
use App\Models\FixObjectAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function dashboard(): View
    {
        $company = Auth::guard('company')->user();

        $employees = $company->employees()
            ->with('employeeProfile')
            ->orderBy('name')
            ->get();

        $employeeIds = $employees->pluck('id');

        $extraOrders = ExtraAuftrag::where(function ($query) use ($company, $employeeIds) {
            $query->where('company_id', $company->id)
                  ->orWhereHas('assignees', fn ($q) => $q->whereIn('user_id', $employeeIds));
        })
            ->with(['customer:id,name', 'assignees.user:id,name'])
            ->latest('scheduled_date')
            ->limit(20)
            ->get();

        $fixObjects = FixObject::where(function ($query) use ($company, $employeeIds) {
            $query->where('company_id', $company->id)
                  ->orWhereHas('assignments', fn ($q) => $q->whereIn('user_id', $employeeIds));
        })
            ->with(['customer:id,name', 'assignments.user:id,name'])
            ->orderBy('title')
            ->get();

        $openOrders = $extraOrders->filter(fn (ExtraAuftrag $order) => $order->is_active)->count();
        $activeObjects = $fixObjects->filter(fn (FixObject $object) => $object->is_active)->count();

        return view('company.dashboard', compact(
            'company',
            'employees',
            'extraOrders',
            'fixObjects',
            'openOrders',
            'activeObjects'
        ));
    }

    public function employee(User $employee): View
    {
        $company = Auth::guard('company')->user();

        abort_unless(
            $employee->company_id === $company->id && $employee->isApiUser(),
            404
        );

        $employee->load('employeeProfile');

        $extraOrders = ExtraAuftrag::forEmployee($employee->id)
            ->with('customer:id,name')
            ->latest('scheduled_date')
            ->get();

        $fixAssignments = FixObjectAssignment::forEmployee($employee->id)
            ->with('fixObject.customer:id,name')
            ->latest('assigned_from')
            ->get();

        $shifts = EmployeeShift::forEmployee($employee->id)
            ->latest('start_at')
            ->limit(10)
            ->get();

        $monthlyReports = $employee->monthlyReports()
            ->latest('year')
            ->latest('month')
            ->limit(12)
            ->get();

        return view('company.employee', compact(
            'company',
            'employee',
            'extraOrders',
            'fixAssignments',
            'shifts',
            'monthlyReports'
        ));
    }
}
