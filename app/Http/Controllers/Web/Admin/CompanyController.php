<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::withCount('employees')
            ->with(['employees:id,name,company_id'])
            ->orderBy('name')
            ->paginate(15);

        return view('admin.companies.index', compact('companies'));
    }

    public function create()
    {
        return view('admin.companies.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:companies,name'],
            'email' => ['nullable', 'email', 'max:255', 'unique:companies,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        Company::create($data);

        return redirect()->route('admin.companies.index')
            ->with('success', __('admin.saved_successfully') ?? 'Gespeichert');
    }

    public function show(Company $company)
    {
        $company->load([
            'employees' => fn ($q) => $q->with('employeeProfile')->orderBy('name'),
            'fixObjects.customer:id,name',
            'extraOrders.customer:id,name',
        ]);

        return view('admin.companies.show', compact('company'));
    }

    public function edit(Company $company)
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($company->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('companies', 'email')->ignore($company->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        if (! $request->filled('password')) {
            unset($data['password']);
        }

        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $company->update($data);

        return redirect()->route('admin.companies.index')
            ->with('success', __('admin.saved_successfully') ?? 'Gespeichert');
    }

    public function destroy(Company $company)
    {
        $company->delete();

        return redirect()->route('admin.companies.index')
            ->with('success', __('admin.deleted_successfully') ?? 'Gelöscht');
    }
}
