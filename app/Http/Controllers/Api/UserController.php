<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        return User::query()
            ->with([
                'roles:id,name',
                'employee:id,user_id,employee_number,name,position_id,area_id,branch_id',
                'employee.position:id,name',
                'employee.area:id,name',
                'employee.branch:id,name',
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('employee', function ($employee) use ($search) {
                            $employee->where('employee_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->role($request->role);
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where(
                    'is_active',
                    $request->status === 'active'
                );
            })
            ->latest()
            ->paginate($request->integer('per_page', 10));
    }

    public function employeesWithoutUser()
    {
        $employees = Employee::query()
            ->whereNull('user_id')
            ->whereNull('deleted_at')
            ->with([
                'position:id,name',
                'area:id,name',
                'branch:id,name',
            ])
            ->orderBy('name')
            ->get([
                'id',
                'employee_number',
                'name',
                'email',
                'position_id',
                'area_id',
                'branch_id',
                'user_id',
            ]);

        return response()->json([
            'data' => $employees,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->whereNull('deleted_at'),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => ['required', 'string', 'min:8'],
            'role' => [
                'required',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($validated['employee_id']);

            if ($employee->user_id !== null) {
                abort(422, 'Karyawan ini sudah memiliki akun pengguna.');
            }

            $user = User::create([
                'name' => $employee->name,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $employee->user()->associate($user);
            $employee->save();

            $user->syncRoles([$validated['role']]);

            return $user;
        });

        return response()->json([
            'message' => 'Akun pengguna berhasil dibuat.',
            'data' => $user->load([
                'roles:id,name',
                'employee.position:id,name',
                'employee.area:id,name',
                'employee.branch:id,name',
            ]),
        ], 201);
    }

    public function show(User $user)
    {
        $user->load([
            'roles:id,name',
            'employee.position:id,name',
            'employee.area:id,name',
            'employee.branch:id,name',
        ]);

        return response()->json([
            'data' => $user,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => [
                'sometimes',
                'required',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $user) {
            $data = collect($validated)->except('role')->toArray();

            $user->update($data);

            if (isset($validated['role'])) {
                $user->syncRoles([$validated['role']]);
            }
        });

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => $user->fresh()->load([
                'roles:id,name',
                'employee.position:id,name',
                'employee.area:id,name',
                'employee.branch:id,name',
            ]),
        ]);
    }

    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'message' => 'Password berhasil diperbarui.',
        ]);
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ], 422);
        }

        $user->update([
            'is_active' => false,
        ]);

        return response()->json([
            'message' => 'Pengguna berhasil dinonaktifkan.',
        ]);
    }
}
