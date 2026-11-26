
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_salary_schemes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('position_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('employment_status', 30);

            $table->decimal('basic_salary', 15, 2)->default(0);
            $table->decimal('position_allowance', 15, 2)->default(0);
            $table->decimal('transport_allowance', 15, 2)->default(0);
            $table->decimal('phone_allowance', 15, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['position_id', 'employment_status'],
                'position_status_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('position_salary_schemes');
    }
};
