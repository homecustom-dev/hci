<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeePlacementHistory;
use App\Models\EmployeePositionHistory;
use App\Models\EmployeeSalaryHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private function employeeQuery()
    {
        $user = auth()->user();

        $query = Employee::query();

        if ($user->hasAnyRole([
            'owner',
            'hrd_pusat',
            'admin_pusat',
        ])) {
            return $query;
        }

        if ($user->hasRole('admin_assistant_area')) {
            abort_if(
                !$user->area_id,
                403,
                'Akun belum memiliki area.'
            );

            return $query->where(
                'area_id',
                $user->area_id
            );
        }

        if ($user->hasRole('admin_cabang')) {
            abort_if(
                !$user->branch_id,
                403,
                'Akun belum memiliki cabang.'
            );

            return $query->where(
                'branch_id',
                $user->branch_id
            );
        }

        abort(
            403,
            'Anda tidak memiliki akses data karyawan.'
        );
    }

    private function validatePlacement(Request $request): void
    {
        $user = auth()->user();

        /*
         * Jika area atau cabang belum diisi,
         * tidak perlu validasi hubungan cabang-area.
         */
        if (
            !$request->filled('area_id') ||
            !$request->filled('branch_id')
        ) {
            return;
        }

        $branch = Branch::query()
            ->whereKey($request->branch_id)
            ->where('area_id', $request->area_id)
            ->first();

        abort_unless(
            $branch,
            422,
            'Cabang tidak sesuai dengan area.'
        );

        /*
         * Admin Assistant Area hanya boleh
         * memilih area miliknya.
         */
        if ($user->hasRole('admin_assistant_area')) {
            abort_unless(
                (int) $request->area_id ===
                    (int) $user->area_id,
                403,
                'Anda hanya dapat memilih cabang di area sendiri.'
            );
        }

        /*
         * Admin Cabang hanya boleh memilih
         * cabangnya sendiri.
         */
        if ($user->hasRole('admin_cabang')) {
            abort_unless(
                (int) $request->branch_id ===
                    (int) $user->branch_id,
                403,
                'Anda hanya dapat memilih cabang sendiri.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = $this->employeeQuery()
            ->with([
                'position',
                'area',
                'branch',
            ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where(
                    'employee_number',
                    'ilike',
                    "%{$search}%"
                )
                    ->orWhere(
                        'name',
                        'ilike',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'phone',
                        'ilike',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'email',
                        'ilike',
                        "%{$search}%"
                    );
            });
        }

        foreach ([
            'area_id',
            'branch_id',
            'position_id',
            'employment_status',
        ] as $field) {
            if ($request->filled($field)) {
                $query->where(
                    $field,
                    $request->input($field)
                );
            }
        }

        $perPage = min(
            max(
                (int) $request->input('per_page', 10),
                1
            ),
            100
        );

        return response()->json([
            'data' => $query
                ->orderBy('name')
                ->paginate($perPage),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_number' => [
                'required',
                'string',
                'max:30',
                'unique:employees,employee_number',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:25',
            ],

            'identity_number' => [
                'nullable',
                'string',
                'max:30',
                'unique:employees,identity_number',
            ],

            'gender' => [
                'nullable',
                Rule::in([
                    'male',
                    'female',
                ]),
            ],

            'birth_place' => [
                'nullable',
                'string',
                'max:100',
            ],

            'birth_date' => [
                'nullable',
                'date',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'position_id' => [
                'nullable',
                'exists:positions,id',
            ],

            'area_id' => [
                'nullable',
                'exists:areas,id',
            ],

            'branch_id' => [
                'nullable',
                'exists:branches,id',
            ],

            'join_date' => [
                'nullable',
                'date',
            ],

            'employment_status' => [
                'required',
                Rule::in([
                    'training',
                    'probation',
                    'active',
                    'resigned',
                    'terminated',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'basic_salary' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'position_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'transport_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'phone_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        $this->validatePlacement($request);

        return DB::transaction(function () use (
            $validated,
            $request
        ) {
            $employee = Employee::create(
                collect($validated)
                    ->except([
                        'basic_salary',
                        'position_allowance',
                        'transport_allowance',
                        'phone_allowance',
                    ])
                    ->all()
            );

            /*
             * RIWAYAT JABATAN AWAL
             */
            if ($employee->position_id) {
                EmployeePositionHistory::create([
                    'employee_id' => $employee->id,
                    'position_id' => $employee->position_id,
                    'start_date' =>
                        $employee->join_date
                            ?? now()->toDateString(),
                    'changed_by' =>
                        $request->user()->id,
                    'notes' =>
                        'Jabatan awal saat karyawan dibuat.',
                ]);
            }

            /*
             * RIWAYAT PENEMPATAN AWAL
             *
             * Sekarang placement menyimpan:
             * - jabatan
             * - area
             * - cabang
             */
            if (
                $employee->position_id ||
                $employee->area_id ||
                $employee->branch_id
            ) {
                EmployeePlacementHistory::create([
                    'employee_id' =>
                        $employee->id,

                    'position_id' =>
                        $employee->position_id,

                    'area_id' =>
                        $employee->area_id,

                    'branch_id' =>
                        $employee->branch_id,

                    'start_date' =>
                        $employee->join_date
                            ?? now()->toDateString(),

                    'changed_by' =>
                        $request->user()->id,

                    'notes' =>
                        'Penempatan awal saat karyawan dibuat.',
                ]);
            }

            /*
             * RIWAYAT GAJI AWAL
             */
            if ($request->hasAny([
                'basic_salary',
                'position_allowance',
                'transport_allowance',
                'phone_allowance',
            ])) {
                EmployeeSalaryHistory::create([
                    'employee_id' =>
                        $employee->id,

                    'basic_salary' =>
                        $validated['basic_salary'] ?? 0,

                    'position_allowance' =>
                        $validated['position_allowance'] ?? 0,

                    'transport_allowance' =>
                        $validated['transport_allowance'] ?? 0,

                    'phone_allowance' =>
                        $validated['phone_allowance'] ?? 0,

                    'effective_date' =>
                        $employee->join_date
                            ?? now()->toDateString(),

                    'changed_by' =>
                        $request->user()->id,
                ]);
            }

            return response()->json([
                'message' =>
                    'Data karyawan berhasil ditambahkan.',

                'data' => $employee->load([
                    'position',
                    'area',
                    'branch',

                    'positionHistories.position',
                    'positionHistories.changedBy',

                    'placementHistories.position',
                    'placementHistories.area',
                    'placementHistories.branch',
                    'placementHistories.changedBy',

                    'salaryHistories',
                ]),
            ], 201);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */

    public function show(Employee $employee)
    {
        $this->employeeQuery()
            ->whereKey($employee->id)
            ->firstOrFail();

        return response()->json([
            'data' => $employee->load([
                'position',
                'area',
                'branch',

                'positionHistories.position',
                'positionHistories.changedBy',

                'placementHistories.position',
                'placementHistories.area',
                'placementHistories.branch',
                'placementHistories.changedBy',

                'salaryHistories',
            ]),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Employee $employee
    ) {
        $this->employeeQuery()
            ->whereKey($employee->id)
            ->firstOrFail();

        $validated = $request->validate([
            'employee_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique(
                    'employees',
                    'employee_number'
                )->ignore($employee->id),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:25',
            ],

            'identity_number' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique(
                    'employees',
                    'identity_number'
                )->ignore($employee->id),
            ],

            'gender' => [
                'nullable',
                Rule::in([
                    'male',
                    'female',
                ]),
            ],

            'birth_place' => [
                'nullable',
                'string',
                'max:100',
            ],

            'birth_date' => [
                'nullable',
                'date',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'position_id' => [
                'nullable',
                'exists:positions,id',
            ],

            'position_effective_date' => [
                'nullable',
                'date',
            ],

            'area_id' => [
                'nullable',
                'exists:areas,id',
            ],

            'branch_id' => [
                'nullable',
                'exists:branches,id',
            ],

            'join_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:join_date',
            ],

            'employment_status' => [
                'required',
                Rule::in([
                    'training',
                    'probation',
                    'active',
                    'resigned',
                    'terminated',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'basic_salary' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'position_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'transport_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'phone_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'salary_effective_date' => [
                'nullable',
                'date',
            ],
        ]);

        $this->validatePlacement($request);

        return DB::transaction(function () use (
            $validated,
            $request,
            $employee
        ) {
            $oldPosition = $employee->position_id;
            $oldArea = $employee->area_id;
            $oldBranch = $employee->branch_id;

            /*
             * UPDATE DATA UTAMA EMPLOYEE
             */
            $employee->update(
                collect($validated)
                    ->except([
                        'basic_salary',
                        'position_allowance',
                        'transport_allowance',
                        'phone_allowance',
                        'salary_effective_date',
                        'position_effective_date',
                    ])
                    ->all()
            );

            /*
             * RIWAYAT JABATAN
             */
            if (
                (int) $oldPosition !==
                (int) $employee->position_id
            ) {
                $effectiveDate =
                    $validated[
                        'position_effective_date'
                    ]
                    ?? now()->toDateString();

                $currentPosition =
                    $employee
                        ->positionHistories()
                        ->whereNull('end_date')
                        ->latest('start_date')
                        ->first();

                if ($currentPosition) {
                    $currentPosition->update([
                        'end_date' => $effectiveDate,
                    ]);
                }

                if ($employee->position_id) {
                    EmployeePositionHistory::create([
                        'employee_id' =>
                            $employee->id,

                        'position_id' =>
                            $employee->position_id,

                        'start_date' =>
                            $effectiveDate,

                        'changed_by' =>
                            $request->user()->id,

                        'notes' =>
                            'Perubahan jabatan.',
                    ]);
                }
            }

            /*
             * RIWAYAT PENEMPATAN
             *
             * Placement dianggap berubah apabila
             * salah satu dari:
             * - jabatan
             * - area
             * - cabang
             * berubah.
             */
            if (
                (int) $oldPosition !==
                    (int) $employee->position_id ||
                (int) $oldArea !==
                    (int) $employee->area_id ||
                (int) $oldBranch !==
                    (int) $employee->branch_id
            ) {
                $effectiveDate =
                    $validated[
                        'position_effective_date'
                    ]
                    ?? now()->toDateString();

                $currentPlacement =
                    $employee
                        ->placementHistories()
                        ->whereNull('end_date')
                        ->latest('start_date')
                        ->first();

                if ($currentPlacement) {
                    $currentPlacement->update([
                        'end_date' =>
                            $effectiveDate,
                    ]);
                }

                EmployeePlacementHistory::create([
                    'employee_id' =>
                        $employee->id,

                    'position_id' =>
                        $employee->position_id,

                    'area_id' =>
                        $employee->area_id,

                    'branch_id' =>
                        $employee->branch_id,

                    'start_date' =>
                        $effectiveDate,

                    'changed_by' =>
                        $request->user()->id,

                    'notes' =>
                        'Perubahan jabatan/penempatan.',
                ]);
            }

            /*
             * RIWAYAT GAJI
             */
            if ($request->hasAny([
                'basic_salary',
                'position_allowance',
                'transport_allowance',
                'phone_allowance',
            ])) {
                $effectiveDate =
                    $validated[
                        'salary_effective_date'
                    ]
                    ?? now()->toDateString();

                $currentSalary =
                    $employee
                        ->salaryHistories()
                        ->whereNull('end_date')
                        ->latest('effective_date')
                        ->first();

                if ($currentSalary) {
                    $currentSalary->update([
                        'end_date' =>
                            $effectiveDate,
                    ]);
                }

                EmployeeSalaryHistory::create([
                    'employee_id' =>
                        $employee->id,

                    'basic_salary' =>
                        $validated[
                            'basic_salary'
                        ] ?? 0,

                    'position_allowance' =>
                        $validated[
                            'position_allowance'
                        ] ?? 0,

                    'transport_allowance' =>
                        $validated[
                            'transport_allowance'
                        ] ?? 0,

                    'phone_allowance' =>
                        $validated[
                            'phone_allowance'
                        ] ?? 0,

                    'effective_date' =>
                        $effectiveDate,

                    'changed_by' =>
                        $request->user()->id,
                ]);
            }

            return response()->json([
                'message' =>
                    'Data karyawan berhasil diperbarui.',

                'data' => $employee
                    ->fresh()
                    ->load([
                        'position',
                        'area',
                        'branch',

                        'positionHistories.position',
                        'positionHistories.changedBy',

                        'placementHistories.position',
                        'placementHistories.area',
                        'placementHistories.branch',
                        'placementHistories.changedBy',

                        'salaryHistories',
                    ]),
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */

    public function destroy(Employee $employee)
    {
        $this->employeeQuery()
            ->whereKey($employee->id)
            ->firstOrFail();

        $employee->delete();

        return response()->json([
            'message' =>
                'Data karyawan berhasil dinonaktifkan.',
        ]);
    }
}