<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_reconciliations', function (Blueprint $table) {
            $table->id();

            // Date covered by this reconciliation.
            $table->date('reconciliation_date');

            // CASH, BANK, or LIPA_HAPA.
            $table->string('payment_method', 30);

            // Amount recorded in the pharmacy system.
            $table->decimal('system_amount', 14, 2)->default(0);

            // Amount confirmed by the external source or cash count.
            $table->decimal('verified_amount', 14, 2)->default(0);

            // Verified amount minus system amount.
            $table->decimal('variance', 14, 2)->nullable();

            // Reference to a bank statement or provider report.
            $table->string('external_reference')->nullable();

            $table->text('notes')->nullable();

            // draft, submitted, approved, rejected
            $table->string('status', 20)->default('draft');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index([
                'reconciliation_date', 'payment_method'
            ], 'payment_reconciliations_date_method_idx');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_reconciliations');
    }
};
