<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // VAT classification belongs to the medicine.
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('vat_category', 30)
                ->default('standard_rated');
        });

        // VAT pricing mode belongs to the batch selling price.
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->string('vat_pricing_mode', 20)
                ->default('inclusive');
        });

        // Remove pharmacy-level pricing mode.
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn('vat_pricing_mode');
        });
    }

    public function down(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->string('vat_pricing_mode', 20)
                ->default('inclusive');
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropColumn('vat_pricing_mode');
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn('vat_category');
        });
    }
};
