<?php

namespace App\Http\Controllers\Api\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollItemController extends Controller
{
    /**
     * GET /api/payroll/items
     */
    public function index(Request $request): JsonResponse
    {
        $query = PayrollItem::with([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
        ]);

        if ($request->filled('payroll_period_id')) {
            $query->where(
                'payroll_period_id',
                $request->integer('payroll_period_id')
            );
        }

        if ($request->filled('employee_id')) {
            $query->where(
                'employee_id',
                $request->integer('employee_id')
            );
        }

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas('employee', function ($employeeQuery) use ($search) {
                $employeeQuery
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere(
                        'employee_number',
                        'ilike',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'phone',
                        'ilike',
                        "%{$search}%"
                    );
            });
        }

        $items = $query
            ->latest('id')
            ->paginate(
                min(
                    max(
                        (int) $request->input('per_page', 50),
                        1
                    ),
                    100
                )
            );

        return response()->json($items);
    }

    /**
     * GET /api/payroll/items/{payrollItem}
     */
    public function show(PayrollItem $payrollItem): JsonResponse
    {
        $payrollItem->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
        ]);

        return response()->json($payrollItem);
    }

    /**
     * POST /api/payroll/items
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payroll_period_id' => [
                'required',
                'integer',
                'exists:payroll_periods,id',
            ],

            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'basic_salary' => [
                'required',
                'numeric',
                'min:0',
            ],

            'total_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'total_deduction' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $period = PayrollPeriod::findOrFail(
            $validated['payroll_period_id']
        );

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' => 'Periode payroll sudah selesai atau dikunci.',
            ], 422);
        }

        $exists = PayrollItem::where(
            'payroll_period_id',
            $validated['payroll_period_id']
        )
            ->where(
                'employee_id',
                $validated['employee_id']
            )
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Karyawan sudah masuk ke periode payroll ini.',
            ], 422);
        }

        $basicSalary = (float) ($validated['basic_salary'] ?? 0);
        $totalAllowance = (float) ($validated['total_allowance'] ?? 0);
        $totalDeduction = (float) ($validated['total_deduction'] ?? 0);

        $grossSalary = $basicSalary + $totalAllowance;

        $netSalary = max(
            0,
            $grossSalary - $totalDeduction
        );

        $item = PayrollItem::create([
            'payroll_period_id' => $validated['payroll_period_id'],
            'employee_id' => $validated['employee_id'],
            'basic_salary' => $basicSalary,
            'total_allowance' => $totalAllowance,
            'total_deduction' => $totalDeduction,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
            'notes' => $validated['notes'] ?? null,
        ]);

        $item->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
        ]);

        return response()->json([
            'message' => 'Data payroll berhasil ditambahkan.',
            'data' => $item,
        ], 201);
    }

    /**
     * PUT /api/payroll/items/{payrollItem}
     */
    public function update(
        Request $request,
        PayrollItem $payrollItem
    ): JsonResponse {
        $period = $payrollItem->payrollPeriod;

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' => 'Payroll yang sudah selesai atau dikunci tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'basic_salary' => [
                'required',
                'numeric',
                'min:0',
            ],

            'total_allowance' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'total_deduction' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $duplicate = PayrollItem::where(
            'payroll_period_id',
            $payrollItem->payroll_period_id
        )
            ->where(
                'employee_id',
                $validated['employee_id']
            )
            ->where(
                'id',
                '!=',
                $payrollItem->id
            )
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Karyawan sudah memiliki data payroll pada periode ini.',
            ], 422);
        }

        $basicSalary = (float) ($validated['basic_salary'] ?? 0);
        $totalAllowance = (float) ($validated['total_allowance'] ?? 0);
        $totalDeduction = (float) ($validated['total_deduction'] ?? 0);

        $grossSalary = $basicSalary + $totalAllowance;

        $netSalary = max(
            0,
            $grossSalary - $totalDeduction
        );

        $payrollItem->update([
            'employee_id' => $validated['employee_id'],
            'basic_salary' => $basicSalary,
            'total_allowance' => $totalAllowance,
            'total_deduction' => $totalDeduction,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
            'notes' => $validated['notes'] ?? null,
        ]);

        $payrollItem->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
        ]);

        return response()->json([
            'message' => 'Data payroll berhasil diperbarui.',
            'data' => $payrollItem,
        ]);
    }

    /**
     * DELETE /api/payroll/items/{payrollItem}
     */
    public function destroy(PayrollItem $payrollItem): JsonResponse
    {
        $period = $payrollItem->payrollPeriod;

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' => 'Data payroll tidak dapat dihapus karena periode sudah selesai atau dikunci.',
            ], 422);
        }

        $payrollItem->delete();

        return response()->json([
            'message' => 'Data payroll berhasil dihapus.',
        ]);
    }

    /**
     * POST /api/payroll/items/generate
     *
     * Generate payroll berdasarkan karyawan aktif.
     *
     * Sumber:
     * - Employee employment_status
     * - Salary Scheme berdasarkan posisi
     * - Salary Scheme Allowances
     */
    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payroll_period_id' => [
                'required',
                'integer',
                'exists:payroll_periods,id',
            ],
        ]);

        $period = PayrollPeriod::findOrFail(
            $validated['payroll_period_id']
        );

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' => 'Periode payroll sudah selesai atau dikunci.',
            ], 422);
        }

        /*
         * Ambil karyawan yang status employment-nya aktif.
         */
        $employees = Employee::query()
            ->where('employment_status', 'active')
            ->with([
                'position.salarySchemes.allowances',
            ])
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($employees as $employee) {

            /*
             * Jangan buat payroll item ganda
             * pada periode yang sama.
             */
            $exists = PayrollItem::where(
                'payroll_period_id',
                $period->id
            )
                ->where(
                    'employee_id',
                    $employee->id
                )
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $basicSalary = 0;
            $totalAllowance = 0;

            /*
             * Ambil salary scheme berdasarkan:
             * posisi karyawan
             * + employment status active
             */
            if ($employee->position) {

                $salaryScheme = $employee->position
                    ->salarySchemes
                    ->firstWhere(
                        'employment_status',
                        'active'
                    );

                if ($salaryScheme) {

                    /*
                     * Gaji pokok
                     */
                    $basicSalary = (float) $salaryScheme->basic_salary;

                    /*
                     * Total seluruh tunjangan
                     *
                     * SalaryScheme:
                     * - position_id
                     * - employment_status
                     * - basic_salary
                     *
                     * SalarySchemeAllowance:
                     * - salary_scheme_id
                     * - allowance_id
                     * - amount
                     */
                    $totalAllowance = (float) $salaryScheme
                        ->allowances
                        ->sum('amount');
                }
            }

            $grossSalary = $basicSalary + $totalAllowance;

            /*
             * Generate awal belum memasukkan
             * potongan Finance.
             *
             * Potongan akan masuk melalui
             * Payroll Deduction.
             */
            $totalDeduction = 0;

            $netSalary = max(
                0,
                $grossSalary - $totalDeduction
            );

            PayrollItem::create([
                'payroll_period_id' => $period->id,
                'employee_id' => $employee->id,
                'basic_salary' => $basicSalary,
                'total_allowance' => $totalAllowance,
                'total_deduction' => $totalDeduction,
                'gross_salary' => $grossSalary,
                'net_salary' => $netSalary,
                'notes' => 'Generated otomatis dari Salary Scheme.',
            ]);

            $created++;
        }

        return response()->json([
            'message' => 'Data payroll berhasil digenerate.',
            'created' => $created,
            'skipped' => $skipped,
        ]);
    }
}