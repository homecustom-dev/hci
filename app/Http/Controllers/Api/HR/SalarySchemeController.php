<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\SalaryScheme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalarySchemeController extends Controller
{
    public function index(Request $request)
    {
        $query = SalaryScheme::with([
            'position',
            'allowances.allowance',
        ]);

        if ($request->position_id) {
            $query->where('position_id', $request->position_id);
        }

        if ($request->employment_status) {
            $query->where(
                'employment_status',
                $request->employment_status
            );
        }

        $data = $query
            ->latest()
            ->get();

        return response()->json([
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'position_id' => 'required|exists:positions,id',
            'employment_status' => 'required|in:training,probation,active',
            'basic_salary' => 'required|numeric|min:0',

            'allowances' => 'nullable|array',

            'allowances.*.allowance_id'
                => 'required|exists:allowances,id',

            'allowances.*.amount'
                => 'required|numeric|min:0',
        ]);

        $scheme = DB::transaction(function () use ($request) {

            $scheme = SalaryScheme::create([
                'position_id' => $request->position_id,
                'employment_status' => $request->employment_status,
                'basic_salary' => $request->basic_salary,
            ]);

            foreach ($request->allowances ?? [] as $item) {
                $scheme->allowances()->create([
                    'allowance_id' => $item['allowance_id'],
                    'amount' => $item['amount'],
                ]);
            }

            return $scheme;
        });

        return response()->json([
            'message' => 'Skema gaji berhasil ditambahkan.',
            'data' => $scheme->load([
                'position',
                'allowances.allowance',
            ]),
        ], 201);
    }

    public function show($id)
    {
        $scheme = SalaryScheme::with([
            'position',
            'allowances.allowance',
        ])->findOrFail($id);

        return response()->json([
            'data' => $scheme,
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'position_id' => 'required|exists:positions,id',
            'employment_status' => 'required|in:training,probation,active',
            'basic_salary' => 'required|numeric|min:0',

            'allowances' => 'nullable|array',

            'allowances.*.allowance_id'
                => 'required|exists:allowances,id',

            'allowances.*.amount'
                => 'required|numeric|min:0',
        ]);

        $scheme = SalaryScheme::findOrFail($id);

        DB::transaction(function () use ($request, $scheme) {

            $scheme->update([
                'position_id' => $request->position_id,
                'employment_status' => $request->employment_status,
                'basic_salary' => $request->basic_salary,
            ]);

            $scheme->allowances()->delete();

            foreach ($request->allowances ?? [] as $item) {
                $scheme->allowances()->create([
                    'allowance_id' => $item['allowance_id'],
                    'amount' => $item['amount'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Skema gaji berhasil diperbarui.',
            'data' => $scheme->fresh()->load([
                'position',
                'allowances.allowance',
            ]),
        ]);
    }

    public function destroy($id)
    {
        $scheme = SalaryScheme::findOrFail($id);

        $scheme->delete();

        return response()->json([
            'message' => 'Skema gaji berhasil dihapus.',
        ]);
    }
}