<?php

namespace App\Http\Controllers\Api\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollSettingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PayrollSetting::query();

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('is_active')) {
            $query->where(
                'is_active',
                filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
            );
        }

        $settings = $query
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(min((int) $request->get('per_page', 20), 100));

        return response()->json($settings);
    }

    public function show(PayrollSetting $payrollSetting): JsonResponse
    {
        return response()->json([
            'data' => $payrollSetting,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Z0-9_]+$/',
                'unique:payroll_settings,code',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'category' => [
                'required',
                Rule::in([
                    'attendance',
                    'salary',
                    'allowance',
                    'deduction',
                    'overtime',
                    'bonus',
                    'tax',
                    'other',
                ]),
            ],

            'value' => [
                'required',
                'numeric',
            ],

            'value_type' => [
                'required',
                Rule::in([
                    'number',
                    'currency',
                    'percentage',
                    'days',
                    'hours',
                    'boolean',
                ]),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $setting = PayrollSetting::create($validated);

        return response()->json([
            'message' => 'Pengaturan payroll berhasil ditambahkan.',
            'data' => $setting,
        ], 201);
    }

    public function update(
        Request $request,
        PayrollSetting $payrollSetting
    ): JsonResponse {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Z0-9_]+$/',
                Rule::unique('payroll_settings', 'code')
                    ->ignore($payrollSetting->id),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'category' => [
                'required',
                Rule::in([
                    'attendance',
                    'salary',
                    'allowance',
                    'deduction',
                    'overtime',
                    'bonus',
                    'tax',
                    'other',
                ]),
            ],

            'value' => [
                'required',
                'numeric',
            ],

            'value_type' => [
                'required',
                Rule::in([
                    'number',
                    'currency',
                    'percentage',
                    'days',
                    'hours',
                    'boolean',
                ]),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $payrollSetting->update($validated);

        return response()->json([
            'message' => 'Pengaturan payroll berhasil diperbarui.',
            'data' => $payrollSetting->fresh(),
        ]);
    }

    public function destroy(
        PayrollSetting $payrollSetting
    ): JsonResponse {
        $payrollSetting->delete();

        return response()->json([
            'message' => 'Pengaturan payroll berhasil dihapus.',
        ]);
    }

    public function toggle(
        PayrollSetting $payrollSetting
    ): JsonResponse {
        $payrollSetting->update([
            'is_active' => !$payrollSetting->is_active,
        ]);

        return response()->json([
            'message' => $payrollSetting->is_active
                ? 'Pengaturan payroll diaktifkan.'
                : 'Pengaturan payroll dinonaktifkan.',
            'data' => $payrollSetting->fresh(),
        ]);
    }
}