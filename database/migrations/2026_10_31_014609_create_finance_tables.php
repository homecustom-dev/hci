
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. FINANCE ACCOUNTS
        |--------------------------------------------------------------------------
        */

        Schema::create('finance_accounts', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('area_id')->nullable();

            $table->string('code', 30)->unique();
            $table->string('name');

            $table->enum('account_type', ['cash', 'bank']);

            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_holder')->nullable();

            $table->decimal('opening_balance', 15, 2)->default(0);

            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();

            $table->index('area_id');
        });

        /*
        |--------------------------------------------------------------------------
        | 2. FINANCE CATEGORIES
        |--------------------------------------------------------------------------
        */

        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();

            $table->string('code', 30)->unique();
            $table->string('name');

            $table->enum('type', ['income', 'expense']);

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | 3. INVOICES
        |--------------------------------------------------------------------------
        */

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('area_id')->nullable();

            $table->string('invoice_number')->unique();

            $table->enum('direction', [
                'receivable',
                'payable'
            ]);

            $table->string('counterparty_name');
            $table->string('counterparty_contact')->nullable();

            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);

            $table->decimal('paid_amount', 15, 2)->default(0);

            $table->enum('status', [
                'draft',
                'unpaid',
                'partially_paid',
                'paid',
                'overdue',
                'cancelled'
            ])->default('draft');

            $table->text('notes')->nullable();
            $table->string('attachment')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();

            $table->index(['area_id', 'status']);
            $table->index('due_date');
        });

        /*
        |--------------------------------------------------------------------------
        | 4. CASH ADVANCES / KASBON
        |--------------------------------------------------------------------------
        */

        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('area_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();

            $table->string('request_number')->unique();

            $table->unsignedBigInteger('requested_by');

            $table->date('request_date');

            $table->decimal('amount', 15, 2);

            $table->string('purpose');
            $table->text('notes')->nullable();

            $table->enum('status', [
                'draft',
                'submitted',
                'approved',
                'rejected',
                'disbursed',
                'settled',
                'cancelled'
            ])->default('draft');

            // Owner atau Finance Pusat yang menyetujui
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->text('rejection_reason')->nullable();

            // Finance Area yang mencairkan
            $table->unsignedBigInteger('disbursed_by')->nullable();
            $table->timestamp('disbursed_at')->nullable();

            // Pelunasan kasbon
            $table->decimal('settled_amount', 15, 2)->default(0);
            $table->date('settled_at')->nullable();

            $table->timestamps();

            $table->index(['area_id', 'status']);
            $table->index('employee_id');
            $table->index('requested_by');
        });

        /*
        |--------------------------------------------------------------------------
        | 5. REIMBURSEMENTS / REMBESAN
        |--------------------------------------------------------------------------
        */

        Schema::create('reimbursements', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('area_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();

            $table->string('reimbursement_number')->unique();

            $table->unsignedBigInteger('requested_by');

            $table->date('expense_date');

            $table->string('title');
            $table->text('description')->nullable();

            $table->decimal('amount', 15, 2);

            $table->string('receipt_path');

            $table->enum('status', [
                'draft',
                'submitted',
                'approved',
                'rejected',
                'paid',
                'cancelled'
            ])->default('draft');

            // Owner atau Finance Pusat yang menyetujui
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->text('rejection_reason')->nullable();

            // Finance Area yang membayar
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['area_id', 'status']);
            $table->index('employee_id');
            $table->index('requested_by');
        });

        /*
        |--------------------------------------------------------------------------
        | 6. FINANCE TRANSACTIONS
        |--------------------------------------------------------------------------
        */

        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('area_id')->nullable();

            $table->unsignedBigInteger('finance_account_id')->nullable();
            $table->unsignedBigInteger('finance_category_id')->nullable();

            $table->string('transaction_number')->unique();

            $table->enum('type', [
                'income',
                'expense'
            ]);

            $table->date('transaction_date');

            $table->decimal('amount', 15, 2);

            $table->string('description');

            $table->string('reference_number')->nullable();

            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('cash_advance_id')->nullable();
            $table->unsignedBigInteger('reimbursement_id')->nullable();

            $table->enum('status', [
                'draft',
                'posted',
                'cancelled'
            ])->default('draft');

            $table->text('notes')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->timestamp('posted_at')->nullable();

            $table->timestamps();

            $table->index(['area_id', 'transaction_date']);
            $table->index(['type', 'status']);
            $table->index('finance_account_id');
            $table->index('finance_category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('reimbursements');
        Schema::dropIfExists('cash_advances');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('finance_categories');
        Schema::dropIfExists('finance_accounts');
    }
};
