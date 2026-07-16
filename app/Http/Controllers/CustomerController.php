<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->withCount('sales')
            ->withSum('sales as sales_total', 'total')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $term = $request->input('q');
                $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%");
            }))
            ->when($request->input('filter') === 'due', fn ($q) => $q->where('due_balance', '>', 0))
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $request->only(['q', 'filter']),
            'totalDue' => (float) Customer::sum('due_balance'),
        ]);
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer()]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validateData($request));
        ActivityLog::record('created', "Customer “{$customer->name}” added", $customer);

        return redirect()->route('customers.index')->with('success', __('messages.common.created_msg'));
    }

    public function show(Customer $customer)
    {
        $customer->loadCount('sales');
        $sales = $customer->sales()->latest('sale_date')->limit(20)->get();
        $totalSpent = (float) $customer->sales()->sum('total');

        return view('customers.show', compact('customer', 'sales', 'totalSpent'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validateData($request));
        ActivityLog::record('updated', "Customer “{$customer->name}” updated", $customer);

        return redirect()->route('customers.index')->with('success', __('messages.common.updated_msg'));
    }

    public function destroy(Customer $customer)
    {
        $name = $customer->name;
        $customer->delete();
        ActivityLog::record('deleted', "Customer “{$name}” deleted");

        return redirect()->route('customers.index')->with('success', __('messages.customers.deleted'));
    }

    public function clearDue(Customer $customer)
    {
        $customer->update(['due_balance' => 0]);
        ActivityLog::record('updated', "Cleared due for “{$customer->name}”", $customer);

        return back()->with('success', __('messages.common.saved'));
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
