<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Reimbursement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReimbursementController extends Controller
{
    /**
     * Menampilkan daftar pengajuan rembesan.
     */
    public function index(Request $request)
    {
        $query = Reimbursement::with([
            'requester:id,name',
            'approver:id,name',
            'payer:id,name',
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('reimbursement_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate(
                'expense_date',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'expense_date',
                '<=',
                $request->end_date
            );
        }

        return response()->json([
            'message' => 'Data rembesan berhasil dimuat.',
            'data' => $query->paginate(20),
        ]);
    }

    /**
     * Mengajukan rembesan.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses mengajukan rembesan.'
        );

        $data = $request->validate([
            'area_id' => ['nullable', 'integer'],
            'employee_id' => [
                'nullable',
                'integer',
                'exists:employees,id',
            ],
            'expense_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
            'receipt' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
            'submit' => ['sometimes', 'boolean'],
        ]);

        $receiptPath = $request->file('receipt')->store(
            'finance/reimbursements',
            'public'
        );

        $submit = $request->boolean('submit', true);

        $reimbursement = Reimbursement::create([
            'area_id' => $data['area_id'] ?? null,
            'employee_id' => $data['employee_id'] ?? null,

            'reimbursement_number' => $this->generateNumber(),

            'requested_by' => $request->user()->id,

            'expense_date' => $data['expense_date'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount'],

            'receipt_path' => $receiptPath,

            'status' => $submit ? 'submitted' : 'draft',
        ]);

        return response()->json([
            'message' => 'Pengajuan rembesan berhasil dibuat.',
            'data' => $reimbursement,
        ], 201);
    }

    /**
     * Melihat detail rembesan.
     */
    public function show(Reimbursement $reimbursement)
    {
        return response()->json([
            'message' => 'Detail rembesan berhasil dimuat.',
            'data' => $reimbursement->load([
                'requester:id,name',
                'approver:id,name',
                'payer:id,name',
            ]),
        ]);
    }

    /**
     * Menyetujui pengajuan rembesan.
     */
    public function approve(
        Request $request,
        Reimbursement $reimbursement
    ) {
        abort_unless(
            $request->user()->can('finance.approve'),
            403,
            'Anda tidak memiliki hak persetujuan rembesan.'
        );

        $data = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use (
            $request,
            $reimbursement,
            $data
        ) {
            $record = Reimbursement::whereKey($reimbursement->id)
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
                'message' => 'Pengajuan rembesan berhasil disetujui.',
                'data' => $record->fresh(),
            ]);
        });
    }

    /**
     * Menolak pengajuan rembesan.
     */
    public function reject(
        Request $request,
        Reimbursement $reimbursement
    ) {
        abort_unless(
            $request->user()->can('finance.approve'),
            403,
            'Anda tidak memiliki hak menolak rembesan.'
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
            $reimbursement,
            $data
        ) {
            $record = Reimbursement::whereKey($reimbursement->id)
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
                'message' => 'Pengajuan rembesan ditolak.',
                'data' => $record->fresh(),
            ]);
        });
    }

    /**
     * Membayar rembesan yang sudah disetujui.
     */
    public function pay(
        Request $request,
        Reimbursement $reimbursement
    ) {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses membayar rembesan.'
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
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        return DB::transaction(function () use (
            $request,
            $reimbursement,
            $data
        ) {
            $record = Reimbursement::whereKey($reimbursement->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $record->status === 'approved',
                422,
                'Rembesan harus disetujui sebelum dibayar.'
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

                'description' => 'Pembayaran rembesan '
                    . $record->reimbursement_number,

                'reference_number' => $record->reimbursement_number,

                'reimbursement_id' => $record->id,

                'status' => 'posted',
                'notes' => $data['notes'] ?? null,

                'created_by' => $request->user()->id,
                'posted_by' => $request->user()->id,
                'posted_at' => now(),
            ]);

            $record->update([
                'status' => 'paid',
                'paid_by' => $request->user()->id,
                'paid_at' => now(),
            ]);

            return response()->json([
                'message' => 'Rembesan berhasil dibayar.',
                'data' => [
                    'reimbursement' => $record->fresh(),
                    'transaction' => $transaction,
                ],
            ]);
        });
    }

    /**
     * Membuat nomor rembesan otomatis.
     */
    private function generateNumber(): string
    {
        do {
            $number = 'RMB-'
                . now()->format('Ymd')
                . '-'
                . Str::upper(Str::random(6));
        } while (
            Reimbursement::where(
                'reimbursement_number',
                $number
            )->exists()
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
