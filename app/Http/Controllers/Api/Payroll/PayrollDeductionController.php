<?php

namespace App\Http\Controllers\Api\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollDeduction;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\Payroll\AttendanceDeductionService;


class PayrollDeductionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PayrollDeduction::with([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
            'createdBy',
            'approvedBy',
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

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($employee) use ($search) {
                        $employee
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere(
                                'employee_code',
                                'like',
                                "%{$search}%"
                            );
                    });
            });
        }

        $deductions = $query
            ->latest('id')
            ->paginate(
                min(
                    (int) $request->input('per_page', 50),
                    100
                )
            );

        return response()->json($deductions);
    }

    public function show(
        PayrollDeduction $payrollDeduction
    ): JsonResponse {
        $payrollDeduction->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
            'createdBy',
            'approvedBy',
        ]);

        return response()->json($payrollDeduction);
    }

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

            'type' => [
                'required',
                Rule::in([
                    'kasbon',
                    'kerugian',
                    'absensi',
                    'lainnya',
                ]),
            ],

            'code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'attachment_path' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $period = PayrollPeriod::findOrFail(
            $validated['payroll_period_id']
        );

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' =>
                    'Periode payroll sudah selesai atau dikunci.',
            ], 422);
        }

        $deduction = PayrollDeduction::create([
            ...$validated,
            'status' => 'pending',
            'created_by' => auth()->id(),
        ]);

        $deduction->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
            'createdBy',
        ]);

        return response()->json([
            'message' => 'Potongan payroll berhasil ditambahkan.',
            'data' => $deduction,
        ], 201);
    }

    public function update(
        Request $request,
        PayrollDeduction $payrollDeduction
    ): JsonResponse {
        $period = $payrollDeduction->payrollPeriod;

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' =>
                    'Potongan tidak dapat diubah karena periode sudah selesai atau dikunci.',
            ], 422);
        }

        if ($payrollDeduction->status === 'approved') {
            return response()->json([
                'message' =>
                    'Potongan yang sudah disetujui tidak dapat diedit.',
            ], 422);
        }

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'type' => [
                'required',
                Rule::in([
                    'kasbon',
                    'kerugian',
                    'absensi',
                    'lainnya',
                ]),
            ],

            'code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'attachment_path' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $payrollDeduction->update([
            ...$validated,
            'status' => 'pending',
            'rejection_reason' => null,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $payrollDeduction->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
            'createdBy',
        ]);

        return response()->json([
            'message' => 'Potongan payroll berhasil diperbarui.',
            'data' => $payrollDeduction,
        ]);
    }

    public function approve(
        PayrollDeduction $payrollDeduction
    ): JsonResponse {
        $period = $payrollDeduction->payrollPeriod;

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' =>
                    'Periode payroll sudah selesai atau dikunci.',
            ], 422);
        }

        if ($payrollDeduction->status === 'approved') {
            return response()->json([
                'message' => 'Potongan sudah disetujui.',
            ], 422);
        }

        if ($payrollDeduction->status === 'rejected') {
            return response()->json([
                'message' =>
                    'Potongan yang ditolak harus diperbarui terlebih dahulu.',
            ], 422);
        }

        $payrollDeduction->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        $payrollDeduction->load([
            'employee.position',
            'employee.area',
            'employee.branch',
            'payrollPeriod',
            'createdBy',
            'approvedBy',
        ]);

        return response()->json([
            'message' => 'Potongan payroll berhasil disetujui.',
            'data' => $payrollDeduction,
        ]);
    }

    public function reject(
        Request $request,
        PayrollDeduction $payrollDeduction
    ): JsonResponse {
        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'min:3',
            ],
        ]);

        $period = $payrollDeduction->payrollPeriod;

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' =>
                    'Periode payroll sudah selesai atau dikunci.',
            ], 422);
        }

        if ($payrollDeduction->status === 'approved') {
            return response()->json([
                'message' =>
                    'Potongan yang sudah disetujui tidak dapat ditolak.',
            ], 422);
        }

        $payrollDeduction->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return response()->json([
            'message' => 'Potongan payroll ditolak.',
            'data' => $payrollDeduction->fresh([
                'employee',
                'payrollPeriod',
            ]),
        ]);
    }

    public function destroy(
        PayrollDeduction $payrollDeduction
    ): JsonResponse {
        $period = $payrollDeduction->payrollPeriod;

        if (in_array($period->status, ['completed', 'locked'], true)) {
            return response()->json([
                'message' =>
                    'Potongan tidak dapat dihapus karena periode sudah selesai atau dikunci.',
            ], 422);
        }

        if ($payrollDeduction->status === 'approved') {
            return response()->json([
                'message' =>
                    'Potongan yang sudah disetujui tidak dapat dihapus.',
            ], 422);
        }

        $payrollDeduction->delete();

        return response()->json([
            'message' => 'Potongan payroll berhasil dihapus.',
        ]);
    }

    /**
     * Sinkronisasi total potongan yang sudah APPROVED
     * ke payroll_items.
     */
    public function syncPayrollItem(
        PayrollPeriod $payrollPeriod,
        int $employeeId
    ): JsonResponse {
        $totalDeduction = PayrollDeduction::where(
            'payroll_period_id',
            $payrollPeriod->id
        )
            ->where(
                'employee_id',
                $employeeId
            )
            ->where(
                'status',
                'approved'
            )
            ->sum('amount');

        $payrollItem = PayrollItem::where(
            'payroll_period_id',
            $payrollPeriod->id
        )
            ->where(
                'employee_id',
                $employeeId
            )
            ->first();

        if (!$payrollItem) {
            return response()->json([
                'message' =>
                    'Data payroll karyawan belum tersedia.',
            ], 422);
        }

        $grossSalary =
            (float) $payrollItem->basic_salary +
            (float) $payrollItem->total_allowance;

        $netSalary = max(
            0,
            $grossSalary - (float) $totalDeduction
        );

        $payrollItem->update([
            'total_deduction' => $totalDeduction,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
        ]);

        return response()->json([
            'message' => 'Total potongan payroll berhasil disinkronkan.',
            'data' => $payrollItem->fresh([
                'employee',
                'payrollPeriod',
            ]),
        ]);
    }
public function generateAttendanceDeductions(
    Request $request,
    AttendanceDeductionService $service
): JsonResponse {
    $validated = $request->validate([
        'payroll_period_id' => [
            'required',
            'exists:payroll_periods,id',
        ],
    ]);

    $payrollPeriod = PayrollPeriod::findOrFail(
        $validated['payroll_period_id']
    );

    if (in_array($payrollPeriod->status, [
        'completed',
        'locked',
    ], true)) {
        return response()->json([
            'message' => 'Payroll yang sudah selesai atau terkunci tidak dapat diproses.',
        ], 422);
    }

    $result = $service->generate($payrollPeriod);

    return response()->json([
        'message' => 'Potongan absensi berhasil digenerate.',
        'data' => $result,
    ]);
}
}