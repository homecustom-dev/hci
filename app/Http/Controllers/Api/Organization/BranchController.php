<?php
namespace App\Http\Controllers\Api\Organization;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $query = Branch::query()
            ->with('area:id,code,name');

        if (! $request->user()->hasRole('owner')) {
            $query->where('area_id', $request->user()->area_id);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        return response()->json([
            'data' => $query->orderBy('name')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'area_id' => ['required', 'exists:areas,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('branches', 'code')
                    ->where('area_id', $request->area_id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $branch = Branch::create($validated);

        return response()->json([
            'message' => 'Cabang berhasil ditambahkan.',
            'data' => $branch->load('area:id,code,name'),
        ], 201);
    }

    public function show(Branch $branch)
    {
        return response()->json([
            'data' => $branch->load('area:id,code,name'),
        ]);
    }

    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'area_id' => ['required', 'exists:areas,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('branches', 'code')
                    ->where('area_id', $request->area_id)
                    ->ignore($branch->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $branch->update($validated);

        return response()->json([
            'message' => 'Cabang berhasil diperbarui.',
            'data' => $branch->load('area:id,code,name'),
        ]);
    }

    public function destroy(Branch $branch)
    {
        if ($branch->users()->exists()) {
            return response()->json([
                'message' => 'Cabang tidak dapat dihapus karena masih memiliki pengguna.',
            ], 422);
        }

        $branch->delete();

        return response()->json([
            'message' => 'Cabang berhasil dihapus.',
        ]);
    }
    public function updateMapping(Request $request, Branch $branch)
{
    $validated = $request->validate([
        'area_id' => [
            'required',
            'integer',
            'exists:areas,id',
        ],
    ]);

    $area = Area::where('id', $validated['area_id'])
        ->where('is_active', true)
        ->first();

    if (! $area) {
        return response()->json([
            'message' => 'Area tidak aktif atau tidak ditemukan.',
        ], 422);
    }

    $branch->update([
        'area_id' => $area->id,
    ]);

    return response()->json([
        'message' => 'Mapping cabang berhasil diperbarui.',
        'data' => $branch->fresh()->load('area'),
    ]);
}
}
