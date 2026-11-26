<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE finance_accounts
            DROP CONSTRAINT IF EXISTS finance_accounts_account_type_check
        ");

        DB::statement("
            ALTER TABLE finance_accounts
            ADD CONSTRAINT finance_accounts_account_type_check
            CHECK (account_type IN ('cash', 'bank', 'ewallet'))
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE finance_accounts
            DROP CONSTRAINT IF EXISTS finance_accounts_account_type_check
        ");

        DB::statement("
            ALTER TABLE finance_accounts
            ADD CONSTRAINT finance_accounts_account_type_check
            CHECK (account_type IN ('cash', 'bank'))
        ");
    }
};