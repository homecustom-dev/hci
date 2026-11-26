<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceAccountController extends Controller
{
    /**
     * Menampilkan semua rekening dan kas.
     */
    public function index(Request $request)
    {
        $query = FinanceAccount::query()->latest();

        if ($request->filled('account_type')) {
            $query->where(
                'account_type',
                $request->account_type
            );
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        return response()->json([
            'message' => 'Data rekening berhasil dimuat.',
            'data' => $query->paginate(15),
        ]);
    }

    /**
     * Menambahkan rekening atau kas baru.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses menambahkan rekening.'
        );

        $data = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'code' => [
                'required',
                'string',
                'max:30',
                'unique:finance_accounts,code',
            ],
            'name' => ['required', 'string', 'max:150'],
'account_type' => [
    'required',
    Rule::in(['cash', 'bank', 'ewallet']),
],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_holder' => ['nullable', 'string', 'max:150'],
            'opening_balance' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'notes' => ['nullable', 'string'],
        ]);

        if ($data['account_type'] === 'cash') {
            $data['bank_name'] = null;
            $data['account_number'] = null;
            $data['account_holder'] = null;
        }

        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['created_by'] = $request->user()->id;
        $data['is_active'] = true;

        $account = FinanceAccount::create($data);

        return response()->json([
            'message' => 'Rekening berhasil ditambahkan.',
            'data' => $account,
        ], 201);
    }

    /**
     * Melihat detail rekening.
     */
    public function show(FinanceAccount $financeAccount)
    {
        return response()->json([
            'message' => 'Detail rekening berhasil dimuat.',
            'data' => $financeAccount,
        ]);
    }

    /**
     * Mengubah informasi rekening.
     */
    public function update(
        Request $request,
        FinanceAccount $financeAccount
    ) {
        abort_unless(
            $request->user()->can('finance.update'),
            403,
            'Anda tidak memiliki akses mengubah rekening.'
        );

        $data = $request->validate([
            'area_id' => ['sometimes', 'nullable', 'integer'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('finance_accounts', 'code')
                    ->ignore($financeAccount->id),
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
'account_type' => [
    'sometimes',
    Rule::in(['cash', 'bank', 'ewallet']),
],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_holder' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
        ]);

        if (
            ($data['account_type'] ?? $financeAccount->account_type) === 'cash'
        ) {
            $data['bank_name'] = null;
            $data['account_number'] = null;
            $data['account_holder'] = null;
        }

        $financeAccount->update($data);

        return response()->json([
            'message' => 'Rekening berhasil diperbarui.',
            'data' => $financeAccount->fresh(),
        ]);
    }

    /**
     * Mengaktifkan atau menonaktifkan rekening.
     */
    public function toggleStatus(
        Request $request,
        FinanceAccount $financeAccount
    ) {
        abort_unless(
            $request->user()->can('finance.update'),
            403,
            'Anda tidak memiliki akses mengubah status rekening.'
        );

        $financeAccount->update([
            'is_active' => !$financeAccount->is_active,
        ]);

        return response()->json([
            'message' => 'Status rekening berhasil diperbarui.',
            'data' => $financeAccount->fresh(),
        ]);
    }
}
