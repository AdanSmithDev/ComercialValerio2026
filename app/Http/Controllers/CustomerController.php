<?php

namespace App\Http\Controllers;

use App\Actions\Customers\DeleteCustomer;
use App\Actions\Customers\SaveCustomer;
use App\Http\Requests\Customers\FilterCustomersRequest;
use App\Http\Requests\Customers\SaveCustomerRequest;
use App\Models\CommercialTransaction;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(FilterCustomersRequest $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        $customers = Customer::query()->with('person')
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->whereHas('person', static function (Builder $person) use ($search): void {
                    $person->whereLike('first_names', "%{$search}%")
                        ->orWhereLike('last_names', "%{$search}%")
                        ->orWhereLike('dni', "%{$search}%")
                        ->orWhereLike('phone', "%{$search}%");
                });
            })
            ->when($status !== '', static fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->latest('id')->paginate(15)->withQueryString();

        return view('customers.index', ['customers' => $customers]);
    }

    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.form', ['customer' => null]);
    }

    /** RF-044 / CU-13. */
    public function history(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        return view('customers.history', [
            'customer' => $customer->load('person'),
            'history' => CommercialTransaction::query()->where('customer_id', $customer->id)
                ->latest('occurred_at')->latest('id')->paginate(15),
        ]);
    }

    public function store(SaveCustomerRequest $request, SaveCustomer $saveCustomer): RedirectResponse
    {
        $saveCustomer->handle($request->customerData());

        return redirect()->route('customers.index')->with('status', 'Cliente registrado.');
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.form', ['customer' => $customer->load('person')]);
    }

    public function update(SaveCustomerRequest $request, Customer $customer, SaveCustomer $saveCustomer): RedirectResponse
    {
        $saveCustomer->handle($request->customerData(), $customer);

        return redirect()->route('customers.index')->with('status', 'Cliente actualizado.');
    }

    public function changeStatus(Customer $customer): RedirectResponse
    {
        Gate::authorize('changeStatus', $customer);

        DB::transaction(static function () use ($customer): void {
            $current = Customer::query()->whereKey($customer->getKey())->lockForUpdate()->firstOrFail();
            $current->update(['is_active' => ! $current->is_active]);
        });

        return redirect()->route('customers.index')->with('status', 'Estado del cliente actualizado.');
    }

    public function confirmStatus(Customer $customer): View
    {
        Gate::authorize('changeStatus', $customer);

        return view('customers.confirm-status', ['customer' => $customer->load('person')]);
    }

    public function confirmDeletion(Customer $customer, DeleteCustomer $deleteCustomer): View
    {
        Gate::authorize('delete', $customer);

        return view('customers.confirm-deletion', [
            'customer' => $customer->load('person'),
            'dependencies' => $deleteCustomer->dependencies($customer),
        ]);
    }

    public function destroy(Customer $customer, DeleteCustomer $deleteCustomer): RedirectResponse
    {
        Gate::authorize('delete', $customer);
        $deleteCustomer->handle($customer);

        return redirect()->route('customers.index')->with('status', 'Cliente eliminado.');
    }
}
