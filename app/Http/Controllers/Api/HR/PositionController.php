<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    public function index(Request $request)
    {
        $query = Position::query()
            ->withCount('employees');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        return response()->json(
            $query->orderBy('name')->paginate(10)
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:positions,code'],
            'name' => ['required', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $position = Position::create($validated);

        return response()->json([
            'message' => 'Jabatan berhasil ditambahkan.',
            'data' => $position,
        ], 201);
    }

    public function show(Position $position)
    {
        return response()->json(
            $position->loadCount('employees')
        );
    }

    public function update(Request $request, Position $position)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('positions', 'code')->ignore($position->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $position->update($validated);

        return response()->json([
            'message' => 'Jabatan berhasil diperbarui.',
            'data' => $position,
        ]);
    }

    public function salaryScheme(Position $position, string $status)
    {
        if (!in_array($status, ['training', 'probation', 'active'], true)) {
            return response()->json([
                'message' => 'Status karyawan tidak valid.',
            ], 422);
        }

        $scheme = $position->salarySchemes()
            ->where('employment_status', $status)
            ->first();

        if (!$scheme) {
            return response()->json([
                'message' => 'Skema gaji untuk tahap ini belum tersedia.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'data' => $scheme,
        ]);
    }

    public function destroy(Position $position)
    {
        if ($position->employees()->exists()) {
            return response()->json([
                'message' => 'Jabatan tidak dapat dihapus karena masih digunakan oleh karyawan.',
            ], 422);
        }

        $position->delete();

        return response()->json([
            'message' => 'Jabatan berhasil dihapus.',
        ]);
    }
}
