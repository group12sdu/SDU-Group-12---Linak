<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        try {
            $employees = User::orderBy('id')->get();
            $editing = $request->filled('edit') ? User::find($request->query('edit')) : null;
            $databaseError = null;
        } catch (QueryException $exception) {
            Log::error('Could not load employee data.', ['exception' => $exception]);
            $employees = collect();
            $editing = null;
            $databaseError = 'Employee data could not be loaded from the website database. Check the database connection and migrations.';
        }

        return view('admin.employees', compact('employees', 'editing', 'databaseError'));
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $data = $this->validated($request, passwordRequired: true);
            $user = User::create($data);
        } catch (QueryException $exception) {
            return $this->databaseError($request, $exception, 'added');
        }

        return redirect()->route('admin.employees.index')
            ->with('toast', ['success', "Employee {$user->name} added."]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        try {
            $data = $this->validated($request, passwordRequired: false, ignore: $employee);

            if (empty($data['password'])) {
                unset($data['password']);
            }
            if ($employee->is($request->user()) && ($data['role'] ?? 'admin') !== 'admin') {
                return back()->with('toast', ['error', 'You cannot remove your own admin role.']);
            }

            $employee->update($data);
        } catch (QueryException $exception) {
            return $this->databaseError($request, $exception, 'updated');
        }

        return redirect()->route('admin.employees.index')
            ->with('toast', ['success', "Employee {$employee->name} updated."]);
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($employee->is($request->user())) {
            return back()->with('toast', ['error', 'You cannot delete your own account.']);
        }

        $name = $employee->name;
        try {
            $employee->delete();
        } catch (QueryException $exception) {
            return $this->databaseError($request, $exception, 'deleted');
        }

        return back()->with('toast', ['warning', "Employee {$name} deleted."]);
    }

    private function validated(Request $request, bool $passwordRequired, ?User $ignore = null): array
    {
        $height = ['nullable', 'integer', 'between:'.User::MIN_HEIGHT.','.User::MAX_HEIGHT];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($ignore)],
            'password' => [$passwordRequired ? 'required' : 'nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['employee', 'admin'])],
            'standing_height' => $height,
            'sitting_height' => $height,
        ]);

        $data['username'] = strtolower(trim($data['username']));

        $standing = $data['standing_height'] ?? null;
        $sitting = $data['sitting_height'] ?? null;
        if ($standing !== null && $sitting !== null && (int) $standing <= (int) $sitting) {
            throw ValidationException::withMessages([
                'standing_height' => 'The standing height must be higher than the sitting height.',
            ]);
        }

        return $data;
    }

    private function databaseError(Request $request, QueryException $exception, string $operation): RedirectResponse
    {
        Log::error("Could not {$operation} employee.", ['exception' => $exception]);

        return back()
            ->withInput($request->except('password'))
            ->with('toast', ['error', "Employee could not be {$operation} because the website database could not complete the change."]);
    }
}
