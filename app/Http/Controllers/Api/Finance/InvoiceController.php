<?php

namespace App\Http\Controllers\Api\Finance;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    /**
     * Menampilkan daftar invoice.
     */
    public function index(Request $request)
    {
        $query = Invoice::query()
            ->latest('invoice_date');

        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('counterparty_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate(
                'invoice_date',
                '>=',
                $request->start_date
            );
        }

        if ($request->filled('end_date')) {
            $query->whereDate(
                'invoice_date',
                '<=',
                $request->end_date
            );
        }

        return response()->json([
            'message' => 'Data invoice berhasil dimuat.',
            'data' => $query->paginate(20),
        ]);
    }

    /**
     * Membuat invoice baru.
     */
    public function store(Request $request)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses membuat invoice.'
        );

        $data = $request->validate([
            'area_id' => ['nullable', 'integer'],

            'direction' => [
                'required',
                Rule::in(['receivable', 'payable']),
            ],

            'counterparty_name' => [
                'required',
                'string',
                'max:150',
            ],

            'counterparty_contact' => [
                'nullable',
                'string',
                'max:100',
            ],

            'invoice_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:invoice_date',
            ],

            'subtotal' => [
                'required',
                'numeric',
                'min:0',
            ],

            'discount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'tax' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $subtotal = (float) $data['subtotal'];
        $discount = (float) ($data['discount'] ?? 0);
        $tax = (float) ($data['tax'] ?? 0);

        if ($discount > $subtotal) {
            return response()->json([
                'message' => 'Diskon tidak boleh melebihi subtotal.',
            ], 422);
        }

        $total = $subtotal - $discount + $tax;

        $invoice = Invoice::create([
            'area_id' => $data['area_id'] ?? null,

            'invoice_number' => $this->generateNumber(),

            'direction' => $data['direction'],

            'counterparty_name' => $data['counterparty_name'],
            'counterparty_contact' => $data['counterparty_contact'] ?? null,

            'invoice_date' => $data['invoice_date'],
            'due_date' => $data['due_date'] ?? null,

            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,

            'total_amount' => $total,
            'paid_amount' => 0,

            'status' => 'unpaid',

            'notes' => $data['notes'] ?? null,

            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Invoice berhasil dibuat.',
            'data' => $invoice,
        ], 201);
    }

    /**
     * Melihat detail invoice.
     */
    public function show(Invoice $invoice)
    {
        return response()->json([
            'message' => 'Detail invoice berhasil dimuat.',
            'data' => $invoice->load('transactions'),
        ]);
    }

    /**
     * Mengubah invoice yang belum memiliki pembayaran.
     */
    public function update(Request $request, Invoice $invoice)
    {
        abort_unless(
            $request->user()->can('finance.update'),
            403,
            'Anda tidak memiliki akses mengubah invoice.'
        );

        abort_unless(
            (float) $invoice->paid_amount === 0.0 &&
            !in_array($invoice->status, ['cancelled', 'paid']),
            422,
            'Invoice yang sudah dibayar atau dibatalkan tidak dapat diedit.'
        );

        $data = $request->validate([
            'counterparty_name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'counterparty_contact' => [
                'nullable',
                'string',
                'max:100',
            ],

            'invoice_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
            ],

            'subtotal' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],

            'discount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'tax' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $subtotal = (float) ($data['subtotal'] ?? $invoice->subtotal);
        $discount = (float) ($data['discount'] ?? $invoice->discount);
        $tax = (float) ($data['tax'] ?? $invoice->tax);

        if ($discount > $subtotal) {
            return response()->json([
                'message' => 'Diskon tidak boleh melebihi subtotal.',
            ], 422);
        }

        $data['total_amount'] = $subtotal - $discount + $tax;

        $invoice->update($data);

        return response()->json([
            'message' => 'Invoice berhasil diperbarui.',
            'data' => $invoice->fresh(),
        ]);
    }

    /**
     * Mencatat pembayaran atau penerimaan invoice.
     *
     * Receivable = uang masuk.
     * Payable = uang keluar.
     */
    public function recordPayment(Request $request, Invoice $invoice)
    {
        abort_unless(
            $request->user()->can('finance.create'),
            403,
            'Anda tidak memiliki akses mencatat pembayaran invoice.'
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

            'amount' => [
                'required',
                'numeric',
                'min:1',
            ],

            'transaction_date' => [
                'required',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        return DB::transaction(function () use (
            $request,
            $invoice,
            $data
        ) {
            $lockedInvoice = Invoice::whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                !in_array($lockedInvoice->status, ['paid', 'cancelled']),
                422,
                'Invoice sudah lunas atau dibatalkan.'
            );

            $remaining = (float) $lockedInvoice->total_amount
                - (float) $lockedInvoice->paid_amount;

            abort_if(
                (float) $data['amount'] > $remaining,
                422,
                'Nominal pembayaran melebihi sisa tagihan.'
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

            $transactionType = $lockedInvoice->direction === 'receivable'
                ? 'income'
                : 'expense';

            abort_unless(
                $category->is_active &&
                $category->type === $transactionType,
                422,
                'Kategori tidak sesuai dengan jenis invoice.'
            );

            $newPaidAmount = (float) $lockedInvoice->paid_amount
                + (float) $data['amount'];

            $newStatus = $newPaidAmount >= (float) $lockedInvoice->total_amount
                ? 'paid'
                : 'partially_paid';

            $transaction = FinanceTransaction::create([
                'area_id' => $lockedInvoice->area_id,

                'finance_account_id' => $account->id,
                'finance_category_id' => $category->id,

                'transaction_number' => $this->generateTransactionNumber(),

                'type' => $transactionType,

                'transaction_date' => $data['transaction_date'],

                'amount' => $data['amount'],

                'description' => (
                    $lockedInvoice->direction === 'receivable'
                        ? 'Penerimaan invoice '
                        : 'Pembayaran invoice '
                ) . $lockedInvoice->invoice_number,

                'reference_number' => $lockedInvoice->invoice_number,

                'invoice_id' => $lockedInvoice->id,

                'status' => 'posted',

                'notes' => $data['notes'] ?? null,

                'created_by' => $request->user()->id,
                'posted_by' => $request->user()->id,
                'posted_at' => now(),
            ]);

            $lockedInvoice->update([
                'paid_amount' => $newPaidAmount,
                'status' => $newStatus,
            ]);

            return response()->json([
                'message' => 'Pembayaran invoice berhasil dicatat.',
                'data' => [
                    'invoice' => $lockedInvoice->fresh(),
                    'transaction' => $transaction,
                    'remaining_amount' => max(
                        0,
                        (float) $lockedInvoice->total_amount - $newPaidAmount
                    ),
                ],
            ]);
        });
    }

    /**
     * Membatalkan invoice yang belum dibayar.
     */
    public function cancel(Request $request, Invoice $invoice)
    {
        abort_unless(
            $request->user()->can('finance.update'),
            403,
            'Anda tidak memiliki akses membatalkan invoice.'
        );

        abort_unless(
            (float) $invoice->paid_amount === 0.0 &&
            $invoice->status !== 'cancelled',
            422,
            'Invoice yang sudah memiliki pembayaran tidak dapat dibatalkan.'
        );

        $invoice->update([
            'status' => 'cancelled',
        ]);

        return response()->json([
            'message' => 'Invoice berhasil dibatalkan.',
            'data' => $invoice->fresh(),
        ]);
    }

    /**
     * Nomor invoice otomatis.
     */
    private function generateNumber(): string
    {
        do {
            $number = 'INV-'
                . now()->format('Ymd')
                . '-'
                . Str::upper(Str::random(6));
        } while (
            Invoice::where('invoice_number', $number)->exists()
        );

        return $number;
    }

    /**
     * Nomor transaksi otomatis.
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
