<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinanceTransactionController extends Controller
{
    /**
     * Menampilkan daftar transaksi.
     */
    public function index(Request $request)
    {
        $query = FinanceTransaction::with([
            'account:id,name,code',
            'category:id,name,type',
            'creator:id,name',
            'poster:id,name',
        ])->latest('transaction_date');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('account_id')) {
            $query->where(
                'finance_account_id',
                $request->account_id
            );
        }

        if ($request->filled('category_id')) {
            $query->where(
                'finance_category_id',
                $request->category_id
            );
        }

        if ($request->filled('start_date')) {
            $query->whereDate(
                'transaction_date',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'transaction_date',
                '<=',
                $request->end_date
            );
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where(
                    'transaction_number',
                    'like',
                    "%{$search}%"
                )->orWhere(
                    'description',
                    'like',
                    "%{$search}%"
                )->orWhere(
                    'reference_number',
                    'like',
                    "%{$search}%"
                );
            });
        }

        return response()->json([
            'message' => 'Data transaksi berhasil dimuat.',
            'data' => $query->paginate(20),
        ]);
    }

    /**
     * Membuat transaksi baru dalam status draft.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses membuat transaksi.'
        );

        $data = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'finance_account_id' => [
                'required',
                'integer',
                'exists:finance_accounts,id',
            ],
            'finance_category_id' => [
                'required',
                'integer',
                'exists:finance_categories,id',
            ],
            'type' => [
                'required',
                Rule::in(['income', 'expense']),
            ],
            'transaction_date' => [
                'required',
                'date',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:1',
            ],
            'description' => [
                'required',
                'string',
                'max:255',
            ],
            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $account = FinanceAccount::findOrFail(
            $data['finance_account_id']
        );

        abort_unless(
            $account->is_active,
            422,
            'Rekening atau kas sudah tidak aktif.'
        );

        $category = FinanceCategory::findOrFail(
            $data['finance_category_id']
        );

        abort_unless(
            $category->is_active,
            422,
            'Kategori transaksi sudah tidak aktif.'
        );

        abort_unless(
            $category->type === $data['type'],
            422,
            'Jenis kategori tidak sesuai dengan jenis transaksi.'
        );

        $transaction = FinanceTransaction::create([
            'area_id' => $data['area_id'] ?? $account->area_id,
            'finance_account_id' => $account->id,
            'finance_category_id' => $category->id,
            'transaction_number' => $this->generateNumber(),
            'type' => $data['type'],
            'transaction_date' => $data['transaction_date'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'reference_number' => $data['reference_number'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Transaksi berhasil disimpan sebagai draft.',
            'data' => $transaction->load([
                'account',
                'category',
            ]),
        ], 201);
    }

    /**
     * Melihat detail transaksi.
     */
    public function show(FinanceTransaction $financeTransaction)
    {
        return response()->json([
            'message' => 'Detail transaksi berhasil dimuat.',
            'data' => $financeTransaction->load([
                'account',
                'category',
                'creator',
                'poster',
            ]),
        ]);
    }

    /**
     * Mengubah transaksi yang masih draft.
     */
    public function update(
        Request $request,
        FinanceTransaction $financeTransaction
    ) {
        abort_unless(
            $request->user()->can('finance.update'),
            403,
            'Anda tidak memiliki akses mengubah transaksi.'
        );

        abort_unless(
            $financeTransaction->status === 'draft',
            422,
            'Hanya transaksi draft yang dapat diubah.'
        );

        $data = $request->validate([
            'finance_account_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:finance_accounts,id',
            ],
            'finance_category_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:finance_categories,id',
            ],
            'type' => [
                'sometimes',
                Rule::in(['income', 'expense']),
            ],
            'transaction_date' => [
                'sometimes',
                'required',
                'date',
            ],
            'amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:1',
            ],
            'description' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $accountId = $data['finance_account_id']
            ?? $financeTransaction->finance_account_id;

        $categoryId = $data['finance_category_id']
            ?? $financeTransaction->finance_category_id;

        $type = $data['type']
            ?? $financeTransaction->type;

        $account = FinanceAccount::findOrFail($accountId);
        $category = FinanceCategory::findOrFail($categoryId);

        abort_unless(
            $account->is_active,
            422,
            'Rekening atau kas sudah tidak aktif.'
        );

        abort_unless(
            $category->is_active,
            422,
            'Kategori sudah tidak aktif.'
        );

        abort_unless(
            $category->type === $type,
            422,
            'Jenis kategori tidak sesuai dengan transaksi.'
        );

        $data['area_id'] = $data['area_id']
            ?? $account->area_id;

        $financeTransaction->update($data);

        return response()->json([
            'message' => 'Transaksi berhasil diperbarui.',
            'data' => $financeTransaction->fresh([
                'account',
                'category',
            ]),
        ]);
    }

    /**
     * Posting transaksi draft.
     * Transaksi posted akan masuk laporan keuangan.
     */
    public function post(
        Request $request,
        FinanceTransaction $financeTransaction
    ) {
        abort_unless(
            $request->user()->can('finance.approve'),
            403,
            'Anda tidak memiliki akses memposting transaksi.'
        );

        return DB::transaction(function () use (
            $request,
            $financeTransaction
        ) {
            $transaction = FinanceTransaction::whereKey(
                $financeTransaction->id
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $transaction->status === 'draft',
                422,
                'Hanya transaksi draft yang dapat diposting.'
            );

            $account = FinanceAccount::whereKey(
                $transaction->finance_account_id
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $account->is_active,
                422,
                'Rekening atau kas sudah tidak aktif.'
            );

            $category = FinanceCategory::findOrFail(
                $transaction->finance_category_id
            );

            abort_unless(
                $category->is_active &&
                $category->type === $transaction->type,
                422,
                'Kategori transaksi tidak valid.'
            );

            $transaction->update([
                'status' => 'posted',
                'posted_by' => $request->user()->id,
                'posted_at' => now(),
            ]);

            return response()->json([
                'message' => 'Transaksi berhasil diposting.',
                'data' => $transaction->fresh([
                    'account',
                    'category',
                    'poster',
                ]),
            ]);
        });
    }

    /**
     * Membatalkan transaksi yang masih draft.
     */
    public function cancel(
        Request $request,
        FinanceTransaction $financeTransaction
    ) {
        abort_unless(
            $request->user()->can('finance.update'),
            403,
            'Anda tidak memiliki akses membatalkan transaksi.'
        );

        abort_unless(
            $financeTransaction->status === 'draft',
            422,
            'Hanya transaksi draft yang dapat dibatalkan.'
        );

        $financeTransaction->update([
            'status' => 'cancelled',
        ]);

        return response()->json([
            'message' => 'Transaksi berhasil dibatalkan.',
            'data' => $financeTransaction->fresh(),
        ]);
    }

    /**
     * Membuat nomor transaksi otomatis.
     */
    private function generateNumber(): string
    {
        do {
            $number = 'TRX-'
                . now()->format('YmdHis')
                . '-'
                . Str::upper(Str::random(5));
        } while (
            FinanceTransaction::where(
                'transaction_number',
                $number
            )->exists()
        );

        return $number;
    }
}
