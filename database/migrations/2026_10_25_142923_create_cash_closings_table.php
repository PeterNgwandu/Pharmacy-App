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
        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();

            // One shared cash drawer: one closing per business date.
            $table->date('closing_date')->unique();

            // Cash available at the beginning of the day.
            $table->decimal('opening_cash', 14, 2)->default(0);

            // Calculated from opening cash and recorded cash movements.
            $table->decimal('cash_sales', 14, 2)->default(0);
            $table->decimal('cash_payments', 14, 2)->default(0);
            $table->decimal('other_cash_in', 14, 2)->default(0);
            $table->decimal('other_cash_out', 14, 2)->default(0);
            $table->decimal('expected_cash', 14, 2)->default(0);

            // Physical cash count entered by the user.
            $table->decimal('actual_cash', 14, 2)->nullable();

            // Actual cash minus expected cash
            $table->decimal('variance', 14, 2)->nullable();
            $table->text('variance_explanation')->nullable();
            $table->text('manager_notes')->nullable();

            // draft, submitted, approved, rejected
            $table->string('status', 20)->default('draft');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_closings');
    }
};
