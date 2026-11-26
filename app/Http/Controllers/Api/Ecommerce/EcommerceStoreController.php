<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\EcommerceStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EcommerceStoreController extends Controller
{
    private array $platforms = [
        'shopee',
        'tiktok_shop',
        'tokopedia',
        'lazada',
    ];

    private function accessibleBranches(Request $request)
    {
        $query = Branch::query();

        if (! $request->user()->hasRole('owner')) {
            $query->where('area_id', $request->user()->area_id);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = EcommerceStore::query()
            ->with('branch:id,area_id,code,name');

        if (! $request->user()->hasRole('owner')) {
            $query->whereHas('branch', function ($branchQuery) use ($request) {
                $branchQuery->where(
                    'area_id',
                    $request->user()->area_id
                );
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('platform')) {
            $query->where('platform', $request->platform);
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->status === 'active'
            );
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('store_name', 'like', "%{$search}%")
                    ->orWhere('store_external_id', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'data' => $query
                ->orderBy('store_name')
                ->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id'),
            ],
            'platform' => [
                'required',
                'string',
                Rule::in($this->platforms),
            ],
            'store_name' => [
                'required',
                'string',
                'max:150',
            ],
            'store_url' => [
                'nullable',
                'url',
                'max:500',
            ],
            'store_external_id' => [
                'nullable',
                'string',
                'max:100',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        abort_unless(
            $this->accessibleBranches($request)
                ->whereKey($validated['branch_id'])
                ->exists(),
            403,
            'Anda tidak memiliki akses ke cabang tersebut.'
        );

        $store = EcommerceStore::create($validated);

        return response()->json([
            'message' => 'Toko e-commerce berhasil ditambahkan.',
            'data' => $store->load('branch:id,area_id,code,name'),
        ], 201);
    }

    public function show(Request $request, EcommerceStore $ecommerceStore)
    {
        $this->authorizeStore($request, $ecommerceStore);

        return response()->json([
            'data' => $ecommerceStore->load(
                'branch:id,area_id,code,name'
            ),
        ]);
    }

    public function update(
        Request $request,
        EcommerceStore $ecommerceStore
    ) {
        $this->authorizeStore($request, $ecommerceStore);

        $validated = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id'),
            ],
            'platform' => [
                'required',
                'string',
                Rule::in($this->platforms),
            ],
            'store_name' => [
                'required',
                'string',
                'max:150',
            ],
            'store_url' => [
                'nullable',
                'url',
                'max:500',
            ],
            'store_external_id' => [
                'nullable',
                'string',
                'max:100',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        abort_unless(
            $this->accessibleBranches($request)
                ->whereKey($validated['branch_id'])
                ->exists(),
            403,
            'Anda tidak memiliki akses ke cabang tersebut.'
        );

        $ecommerceStore->update($validated);

        return response()->json([
            'message' => 'Toko e-commerce berhasil diperbarui.',
            'data' => $ecommerceStore->load(
                'branch:id,area_id,code,name'
            ),
        ]);
    }

    public function destroy(
        Request $request,
        EcommerceStore $ecommerceStore
    ) {
        $this->authorizeStore($request, $ecommerceStore);

        if ($ecommerceStore->dailyReports()->exists()) {
            return response()->json([
                'message' => 'Toko tidak dapat dihapus karena sudah memiliki laporan. Nonaktifkan toko jika sudah tidak digunakan.',
            ], 422);
        }

        $ecommerceStore->delete();

        return response()->json([
            'message' => 'Toko e-commerce berhasil dihapus.',
        ]);
    }

    private function authorizeStore(
        Request $request,
        EcommerceStore $store
    ): void {
        abort_unless(
            $this->accessibleBranches($request)
                ->whereKey($store->branch_id)
                ->exists(),
            403,
            'Anda tidak memiliki akses ke toko tersebut.'
        );
    }
}