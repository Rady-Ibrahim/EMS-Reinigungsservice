<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Location\StoreLocationRequest;
use App\Http\Requests\Admin\Location\UpdateLocationRequest;
use App\Models\Customer;
use App\Models\CustomerLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerLocationController extends Controller
{
    public function index(Customer $customer): View
    {
        $locations = $customer->locations()->withTrashed()->paginate(15);
        return view('admin.locations.index', compact('customer', 'locations'));
    }

    public function all(Request $request): View
    {
        $locations = CustomerLocation::query()
            ->with('customer')
            ->withTrashed()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request) {
                $q = $request->string('q')->toString();
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', "%{$q}%")
                        ->orWhere('city', 'like', "%{$q}%")
                        ->orWhere('street', 'like', "%{$q}%")
                        ->orWhere('postal_code', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.locations.all', compact('locations'));
    }

    public function create(Customer $customer): View
    {
        return view('admin.locations.create', compact('customer'));
    }

    public function createGlobal(): View
    {
        $customer = null;
        $customers = Customer::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.locations.create', compact('customer', 'customers'));
    }

    public function store(StoreLocationRequest $request, Customer $customer): RedirectResponse
    {
        $data = array_merge($request->validated(), ['customer_id' => $customer->id]);
        $customer->locations()->create($data);

        return redirect()->route('admin.customers.locations.index', $customer)
                         ->with('success', __('messages.success'));
    }

    public function storeGlobal(StoreLocationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $customer = Customer::findOrFail($data['customer_id']);
        unset($data['customer_id']);

        $customer->locations()->create($data);

        return redirect()->route('admin.locations.index')
                         ->with('success', __('messages.success'));
    }

    public function show(CustomerLocation $location): View
    {
        $location->load(['customer', 'files.uploader', 'documents', 'auditLogs.user']);
        $customer = $location->customer;
        return view('admin.locations.show', compact('customer', 'location'));
    }

    public function edit(CustomerLocation $location): View
    {
        $customer = $location->customer;
        $customers = Customer::query()->orderBy('name')->get(['id', 'name']);
        return view('admin.locations.edit', compact('customer', 'location', 'customers'));
    }

    public function update(UpdateLocationRequest $request, CustomerLocation $location): RedirectResponse
    {
        $location->update($request->validated());
        return redirect()->route('admin.locations.show', $location)
                         ->with('success', __('messages.success'));
    }

    public function destroy(CustomerLocation $location): RedirectResponse
    {
        $customer = $location->customer;
        $location->delete();
        return redirect()->route('admin.customers.locations.index', $customer)
                         ->with('success', __('messages.locations.deleted'));
    }
}
