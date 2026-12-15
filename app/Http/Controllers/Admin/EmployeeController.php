<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Employees\ManageEmployeeAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterEmployeesRequest;
use App\Http\Requests\Admin\SaveEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeCredentialsRequest;
use App\Http\Requests\Admin\UpdateEmployeeStatusRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Gate;

class EmployeeController extends Controller
{
    private const string IssuedPasswordCookie = 'employee_provisional_password';

    /** RF-013. */
    public function index(FilterEmployeesRequest $request): Response
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        $employees = User::query()
            ->with('person:id,dni,phone')
            ->where('role', 'Employee')
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $query->where(static function (Builder $query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('username', "%{$search}%")
                        ->orWhereHas('person', static function (Builder $person) use ($search): void {
                            $phone = preg_replace('/[\s()+-]/', '', $search) ?? $search;
                            $person->whereLike('dni', "%{$search}%");

                            if ($phone !== '' && ctype_digit($phone)) {
                                $person->orWhereLike('phone', "%{$phone}%");
                            }
                        });
                });
            })
            ->when($status !== '', static fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')->orderBy('id')
            ->paginate(15, ['id', 'person_id', 'name', 'username', 'is_active', 'last_login_at'])
            ->withQueryString();

        $username = $request->session()->pull('employee_username');
        $password = $request->cookie(self::IssuedPasswordCookie);

        return response()->view('admin.employees.index', [
            'employees' => $employees,
            'issuedUsername' => $username,
            'issuedPassword' => is_string($username) && is_string($password) ? $password : null,
        ])->header('Cache-Control', 'no-store, private')
            ->withoutCookie(self::IssuedPasswordCookie, route('admin.employees.index', absolute: false));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.employees.form', ['employee' => null]);
    }

    public function store(SaveEmployeeRequest $request, ManageEmployeeAccount $accounts): RedirectResponse
    {
        [$employee, $password] = $accounts->create($request->identity(), $request->string('password')->toString());

        return $this->redirect('Empleado registrado.', $employee->username, $password);
    }

    public function edit(User $employee): View
    {
        Gate::authorize('update', $employee);

        return view('admin.employees.form', ['employee' => $employee->load('person')]);
    }

    public function update(SaveEmployeeRequest $request, User $employee, ManageEmployeeAccount $accounts): RedirectResponse
    {
        $accounts->update($employee, $request->identity());

        return $this->redirect('Datos del empleado actualizados.');
    }

    public function editCredentials(User $employee): View
    {
        Gate::authorize('update', $employee);

        return view('admin.employees.credentials', ['employee' => $employee]);
    }

    public function changeCredentials(UpdateEmployeeCredentialsRequest $request, User $employee, ManageEmployeeAccount $accounts): RedirectResponse
    {
        $password = $request->string('password')->toString();
        $updated = $accounts->changeCredentials($employee, $password);

        return $this->redirect('Credenciales actualizadas.', $updated->username, $password);
    }

    public function confirmStatus(User $employee): View
    {
        Gate::authorize('update', $employee);

        return view('admin.employees.confirm', ['employee' => $employee, 'deleting' => false, 'dependencies' => []]);
    }

    public function changeStatus(UpdateEmployeeStatusRequest $request, User $employee, ManageEmployeeAccount $accounts): RedirectResponse
    {
        $accounts->changeStatus($employee, $request->boolean('is_active'));

        return $this->redirect('Estado del empleado actualizado.');
    }

    public function confirmDeletion(User $employee, ManageEmployeeAccount $accounts): View
    {
        Gate::authorize('update', $employee);

        return view('admin.employees.confirm', [
            'employee' => $employee,
            'deleting' => true,
            'dependencies' => $accounts->dependencies($employee),
        ]);
    }

    public function destroy(User $employee, ManageEmployeeAccount $accounts): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $accounts->delete($employee);

        return $this->redirect('Empleado eliminado.');
    }

    private function redirect(string $status, ?string $username = null, #[\SensitiveParameter] ?string $password = null): RedirectResponse
    {
        $response = redirect()->route('admin.employees.index')->with('status', $status);

        if ($password !== null) {
            $response->with('employee_username', $username)->withCookie(Cookie::make(
                self::IssuedPasswordCookie,
                $password,
                minutes: 1,
                path: route('admin.employees.index', absolute: false),
                sameSite: 'strict',
            ));
        }

        return $response->header('Cache-Control', 'no-store, private');
    }
}
