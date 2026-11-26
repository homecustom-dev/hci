<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    /**
     * GET /api/hr/shifts
     */
    public function index(Request $request)
    {
        $query = Shift::query();

        /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'ilike', "%{$search}%")
                    ->orWhere('name', 'ilike', "%{$search}%");
            });
        }

        /*
        |--------------------------------------------------------------------------
        | STATUS
        |--------------------------------------------------------------------------
        */

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            }

            if ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

        $shifts = $query
            ->orderBy('start_time')
            ->orderBy('name')
            ->paginate(
                $request->integer('per_page', 10)
            );

        return response()->json([
            'data' => $shifts->items(),
            'meta' => [
                'current_page' => $shifts->currentPage(),
                'last_page' => $shifts->lastPage(),
                'per_page' => $shifts->perPage(),
                'total' => $shifts->total(),
            ],
        ]);
    }

    /**
     * POST /api/hr/shifts
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                'unique:shifts,code',
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'start_time' => [
                'required',
                'date_format:H:i',
            ],

            'end_time' => [
                'required',
                'date_format:H:i',
            ],

            'late_tolerance' => [
                'required',
                'integer',
                'min:0',
                'max:180',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] =
                $request->boolean('is_active');
        } else {
            $validated['is_active'] = true;
        }

        $shift = Shift::create($validated);

        return response()->json([
            'message' => 'Shift berhasil ditambahkan.',
            'data' => $shift,
        ], 201);
    }

    /**
     * GET /api/hr/shifts/{shift}
     */
    public function show(Shift $shift)
    {
        return response()->json([
            'data' => $shift,
        ]);
    }

    /**
     * PUT /api/hr/shifts/{shift}
     */
    public function update(
        Request $request,
        Shift $shift
    ) {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('shifts', 'code')
                    ->ignore($shift->id),
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'start_time' => [
                'required',
                'date_format:H:i',
            ],

            'end_time' => [
                'required',
                'date_format:H:i',
            ],

            'late_tolerance' => [
                'required',
                'integer',
                'min:0',
                'max:180',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] =
                $request->boolean('is_active');
        }

        $shift->update($validated);

        return response()->json([
            'message' => 'Shift berhasil diperbarui.',
            'data' => $shift->fresh(),
        ]);
    }

    /**
     * DELETE /api/hr/shifts/{shift}
     */
    public function destroy(Shift $shift)
    {
        $shift->delete();

        return response()->json([
            'message' => 'Shift berhasil dihapus.',
        ]);
    }
}