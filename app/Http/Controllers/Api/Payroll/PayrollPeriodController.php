<?php

namespace App\Http\Controllers\Api\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollPeriodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PayrollPeriod::query()
            ->with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->status
            );
        }

        if ($request->filled('start_date')) {
            $query->whereDate(
                'period_start',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'period_end',
                '<=',
                $request->end_date
            );
        }

        $perPage = min(
            (int) $request->input('per_page', 20),
            100
        );

        $data = $query
            ->orderByDesc('period_start')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json($data);
    }

    public function show(
        PayrollPeriod $payrollPeriod
    ): JsonResponse {
        $payrollPeriod->load([
            'createdBy:id,name',
            'updatedBy:id,name',
        ]);

        return response()->json($payrollPeriod);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                'unique:payroll_periods,code',
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'period_start' => [
                'required',
                'date',
            ],

            'period_end' => [
                'required',
                'date',
                'after_or_equal:period_start',
            ],

            'payroll_date' => [
                'nullable',
                'date',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'draft',
                    'processing',
                    'completed',
                    'locked',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $overlap = PayrollPeriod::query()
            ->where(function ($query) use ($validated) {
                $query
                    ->whereDate(
                        'period_start',
                        '<=',
                        $validated['period_end']
                    )
                    ->whereDate(
                        'period_end',
                        '>=',
                        $validated['period_start']
                    );
            })
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' =>
                    'Periode payroll bertabrakan dengan periode payroll yang sudah ada.',
            ], 422);
        }

        $validated['status'] =
            $validated['status'] ?? 'draft';

        $validated['created_by'] =
            auth()->id();

        $payrollPeriod =
            PayrollPeriod::create($validated);

        $payrollPeriod->load([
            'createdBy:id,name',
            'updatedBy:id,name',
        ]);

        return response()->json([
            'message' =>
                'Periode payroll berhasil dibuat.',
            'data' => $payrollPeriod,
        ], 201);
    }

    public function update(
        Request $request,
        PayrollPeriod $payrollPeriod
    ): JsonResponse {
        if (
            in_array(
                $payrollPeriod->status,
                ['completed', 'locked'],
                true
            )
        ) {
            return response()->json([
                'message' =>
                    'Periode payroll yang sudah selesai atau dikunci tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique(
                    'payroll_periods',
                    'code'
                )->ignore($payrollPeriod->id),
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'period_start' => [
                'required',
                'date',
            ],

            'period_end' => [
                'required',
                'date',
                'after_or_equal:period_start',
            ],

            'payroll_date' => [
                'nullable',
                'date',
            ],

            'status' => [
                'required',
                Rule::in([
                    'draft',
                    'processing',
                    'completed',
                    'locked',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $overlap = PayrollPeriod::query()
            ->where('id', '!=', $payrollPeriod->id)
            ->where(function ($query) use ($validated) {
                $query
                    ->whereDate(
                        'period_start',
                        '<=',
                        $validated['period_end']
                    )
                    ->whereDate(
                        'period_end',
                        '>=',
                        $validated['period_start']
                    );
            })
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' =>
                    'Periode payroll bertabrakan dengan periode payroll yang sudah ada.',
            ], 422);
        }

        $validated['updated_by'] =
            auth()->id();

        $payrollPeriod->update($validated);

        $payrollPeriod->load([
            'createdBy:id,name',
            'updatedBy:id,name',
        ]);

        return response()->json([
            'message' =>
                'Periode payroll berhasil diperbarui.',
            'data' => $payrollPeriod,
        ]);
    }

    public function destroy(
        PayrollPeriod $payrollPeriod
    ): JsonResponse {
        if (
            in_array(
                $payrollPeriod->status,
                ['processing', 'completed', 'locked'],
                true
            )
        ) {
            return response()->json([
                'message' =>
                    'Periode payroll yang sedang diproses, selesai, atau dikunci tidak dapat dihapus.',
            ], 422);
        }

        $payrollPeriod->delete();

        return response()->json([
            'message' =>
                'Periode payroll berhasil dihapus.',
        ]);
    }
}