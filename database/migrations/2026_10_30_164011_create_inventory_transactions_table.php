
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('transaction_number', 50)->unique();

            // incoming, outgoing, transfer
            $table->enum('type', [
                'incoming',
                'outgoing',
                'transfer',
            ]);

            // draft, posted, cancelled
            $table->enum('status', [
                'draft',
                'posted',
                'cancelled',
            ])->default('draft');

            $table->foreignId('source_location_id')
                ->nullable()
                ->constrained('inventory_locations')
                ->restrictOnDelete();

            $table->foreignId('destination_location_id')
                ->nullable()
                ->constrained('inventory_locations')
                ->restrictOnDelete();

            $table->date('transaction_date');

            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();

            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('transaction_date');
            $table->index('source_location_id');
            $table->index('destination_location_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};
