<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeePlacementHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeePlacementHistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = EmployeePlacementHistory::query()
            ->with([
                'employee.position',
                'position',
                'area',
                'branch',
                'changedBy',
            ])
            ->latest('start_date');

        if ($request->filled('employee_id')) {
            $query->where(
                'employee_id',
                $request->employee_id
            );
        }

        if ($request->filled('position_id')) {
            $query->where(
                'position_id',
                $request->position_id
            );
        }

        if ($request->filled('area_id')) {
            $query->where(
                'area_id',
                $request->area_id
            );
        }

        if ($request->filled('branch_id')) {
            $query->where(
                'branch_id',
                $request->branch_id
            );
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->whereNull('end_date');
            }

            if ($request->status === 'inactive') {
                $query->whereNotNull('end_date');
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere(
                        'employee_number',
                        'ilike',
                        "%{$search}%"
                    );
            });
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
            ],

            'position_id' => [
                'required',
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

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $placement = DB::transaction(function () use (
            $validated,
            $request
        ) {
            /*
             * Jika placement baru aktif,
             * tutup placement aktif sebelumnya.
             */
            if (empty($validated['end_date'])) {
                $current = EmployeePlacementHistory::query()
                    ->where('employee_id', $validated['employee_id'])
                    ->whereNull('end_date')
                    ->latest('start_date')
                    ->first();

                if ($current) {
                    $current->update([
                        'end_date' => $validated['start_date'],
                    ]);
                }
            }

            $placement = EmployeePlacementHistory::create([
                'employee_id' => $validated['employee_id'],
                'position_id' => $validated['position_id'],
                'area_id' => $validated['area_id'] ?? null,
                'branch_id' => $validated['branch_id'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'changed_by' => $request->user()?->id,
            ]);

            /*
             * Sinkronkan posisi + area + cabang aktif
             * ke data utama employee.
             */
            Employee::whereKey($validated['employee_id'])
                ->update([
                    'position_id' => $validated['position_id'],
                    'area_id' => $validated['area_id'] ?? null,
                    'branch_id' => $validated['branch_id'] ?? null,
                ]);

            return $placement;
        });

        return response()->json([
            'message' =>
                'Penempatan karyawan berhasil ditambahkan.',

            'data' => $placement->load([
                'employee.position',
                'position',
                'area',
                'branch',
                'changedBy',
            ]),
        ], 201);
    }

    public function show($id)
    {
        $placement = EmployeePlacementHistory::with([
            'employee.position',
            'position',
            'area',
            'branch',
            'changedBy',
        ])->findOrFail($id);

        return response()->json([
            'data' => $placement,
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
            ],

            'position_id' => [
                'required',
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

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $placement = EmployeePlacementHistory::findOrFail($id);

        DB::transaction(function () use (
            $validated,
            $request,
            $placement
        ) {
            /*
             * Jika record ini dibuat menjadi aktif,
             * tutup record aktif lain milik employee.
             */
            if (empty($validated['end_date'])) {
                EmployeePlacementHistory::query()
                    ->where('employee_id', $validated['employee_id'])
                    ->whereNull('end_date')
                    ->whereKeyNot($placement->id)
                    ->update([
                        'end_date' => $validated['start_date'],
                    ]);
            }

            $placement->update([
                'employee_id' => $validated['employee_id'],
                'position_id' => $validated['position_id'],
                'area_id' => $validated['area_id'] ?? null,
                'branch_id' => $validated['branch_id'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'changed_by' => $request->user()?->id,
            ]);

            /*
             * Jika placement ini aktif,
             * sinkronkan data utama employee.
             */
            if (empty($validated['end_date'])) {
                Employee::whereKey($validated['employee_id'])
                    ->update([
                        'position_id' =>
                            $validated['position_id'],

                        'area_id' =>
                            $validated['area_id'] ?? null,

                        'branch_id' =>
                            $validated['branch_id'] ?? null,
                    ]);
            }
        });

        return response()->json([
            'message' =>
                'Penempatan karyawan berhasil diperbarui.',

            'data' => $placement
                ->fresh()
                ->load([
                    'employee.position',
                    'position',
                    'area',
                    'branch',
                    'changedBy',
                ]),
        ]);
    }

    public function destroy($id)
    {
        $placement =
            EmployeePlacementHistory::findOrFail($id);

        $placement->delete();

        return response()->json([
            'message' =>
                'Riwayat penempatan berhasil dihapus.',
        ]);
    }
}