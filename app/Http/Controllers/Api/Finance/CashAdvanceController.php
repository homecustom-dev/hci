<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\CashAdvance;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CashAdvanceController extends Controller
{
    /**
     * Menampilkan daftar pengajuan kasbon.
     */
public function index(Request $request)
{
    $query = CashAdvance::with([
        'employee:id,employee_number,name',
        'requester:id,name',
        'approver:id,name',
        'disburser:id,name',
    ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate(
                'request_date',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'request_date',
                '<=',
                $request->end_date
            );
        }

        return response()->json([
            'message' => 'Data pengajuan kasbon berhasil dimuat.',
            'data' => $query->paginate(20),
        ]);
    }

    /**
     * Mengajukan kasbon.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses mengajukan kasbon.'
        );

        $data = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'request_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'purpose' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'submit' => ['sometimes', 'boolean'],
        ]);

        $submit = $request->boolean('submit', true);

        $cashAdvance = CashAdvance::create([
            'area_id' => $data['area_id'] ?? null,
            'employee_id' => $data['employee_id'] ?? null,

            'request_number' => $this->generateNumber(),

            'requested_by' => $request->user()->id,

            'request_date' => $data['request_date'],
            'amount' => $data['amount'],
            'purpose' => $data['purpose'],
            'notes' => $data['notes'] ?? null,

            'status' => $submit ? 'submitted' : 'draft',
        ]);

        return response()->json([
            'message' => 'Pengajuan kasbon berhasil dibuat.',
            'data' => $cashAdvance,
        ], 201);
    }

    /**
     * Melihat detail kasbon.
     */
    public function show(CashAdvance $cashAdvance)
    {
        return response()->json([
            'message' => 'Detail kasbon berhasil dimuat.',
            'data' => $cashAdvance->load([
                'requester:id,name',
                'approver:id,name',
                'disburser:id,name',
            ]),
        ]);
    }

    /**
     * Menyetujui pengajuan kasbon.
     * Bisa dilakukan Owner atau Finance Pusat.
     */
    public function approve(Request $request, CashAdvance $cashAdvance)
    {
        abort_unless(
            $request->user()->can('finance.approve'),
            403,
            'Anda tidak memiliki hak persetujuan kasbon.'
        );

        $data = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use (
            $request,
            $cashAdvance,
            $data
        ) {
            $record = CashAdvance::whereKey($cashAdvance->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $record->status === 'submitted',
                422,
                'Pengajuan tidak sedang menunggu persetujuan.'
            );

            $record->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'approval_note' => $data['approval_note'] ?? null,
                'rejection_reason' => null,
            ]);

            return response()->json([
                'message' => 'Pengajuan kasbon berhasil disetujui.',
                'data' => $record->fresh(),
            ]);
        });
    }

    /**
     * Menolak pengajuan kasbon.
     */
    public function reject(Request $request, CashAdvance $cashAdvance)
    {
        abort_unless(
            $request->user()->can('finance.approve'),
            403,
            'Anda tidak memiliki hak menolak kasbon.'
        );

        $data = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        return DB::transaction(function () use (
            $request,
            $cashAdvance,
            $data
        ) {
            $record = CashAdvance::whereKey($cashAdvance->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $record->status === 'submitted',
                422,
                'Pengajuan tidak sedang menunggu persetujuan.'
            );

            $record->update([
                'status' => 'rejected',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
            ]);

            return response()->json([
                'message' => 'Pengajuan kasbon ditolak.',
                'data' => $record->fresh(),
            ]);
        });
    }

    /**
     * Mencairkan kasbon yang sudah disetujui.
     */
    public function disburse(Request $request, CashAdvance $cashAdvance)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses mencairkan kasbon.'
        );

        $data = $request->validate([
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

            'transaction_date' => [
                'required',
                'date',
            ],

            'notes' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use (
            $request,
            $cashAdvance,
            $data
        ) {
            $record = CashAdvance::whereKey($cashAdvance->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $record->status === 'approved',
                422,
                'Kasbon harus disetujui sebelum dicairkan.'
            );

            $account = FinanceAccount::whereKey(
                $data['finance_account_id']
            )->lockForUpdate()->firstOrFail();

            abort_unless(
                $account->is_active,
                422,
                'Rekening atau kas tidak aktif.'
            );

            $category = FinanceCategory::findOrFail(
                $data['finance_category_id']
            );

            abort_unless(
                $category->is_active &&
                $category->type === 'expense',
                422,
                'Kategori harus berupa kategori pengeluaran yang aktif.'
            );

            $transaction = FinanceTransaction::create([
                'area_id' => $record->area_id,
                'finance_account_id' => $account->id,
                'finance_category_id' => $category->id,

                'transaction_number' => $this->generateTransactionNumber(),

                'type' => 'expense',
                'transaction_date' => $data['transaction_date'],
                'amount' => $record->amount,

                'description' => 'Pencairan kasbon ' . $record->request_number,
                'reference_number' => $record->request_number,

                'cash_advance_id' => $record->id,

                'status' => 'posted',
                'notes' => $data['notes'] ?? null,

                'created_by' => $request->user()->id,
                'posted_by' => $request->user()->id,
                'posted_at' => now(),
            ]);

            $record->update([
                'status' => 'disbursed',
                'disbursed_by' => $request->user()->id,
                'disbursed_at' => now(),
            ]);

            return response()->json([
                'message' => 'Kasbon berhasil dicairkan.',
                'data' => [
                    'cash_advance' => $record->fresh(),
                    'transaction' => $transaction,
                ],
            ]);
        });
    }

    /**
     * Membuat nomor kasbon otomatis.
     */
    private function generateNumber(): string
    {
        do {
            $number = 'KSB-'
                . now()->format('Ymd')
                . '-'
                . Str::upper(Str::random(6));
        } while (
            CashAdvance::where('request_number', $number)->exists()
        );

        return $number;
    }

    /**
     * Membuat nomor transaksi otomatis.
     */
    private function generateTransactionNumber(): string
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
