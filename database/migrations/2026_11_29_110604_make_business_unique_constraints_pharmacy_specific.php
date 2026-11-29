
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Categories
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_name_unique');
            $table->unique(
                ['pharmacy_id', 'name'],
                'categories_pharmacy_name_unique'
            );
        });

        // Dosage forms
        Schema::table('dosage_forms', function (Blueprint $table) {
            $table->dropUnique('dosage_forms_name_unique');
            $table->unique(
                ['pharmacy_id', 'name'],
                'dosage_forms_pharmacy_name_unique'
            );
        });

        // Medicines
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropUnique('medicines_barcode_unique');
            $table->unique(
                ['pharmacy_id', 'barcode'],
                'medicines_pharmacy_barcode_unique'
            );
        });

        // Purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique('purchases_purchase_number_unique');
            $table->unique(
                ['pharmacy_id', 'purchase_number'],
                'purchases_pharmacy_number_unique'
            );
        });

        // Sales
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique('sales_invoice_number_unique');
            $table->unique(
                ['pharmacy_id', 'invoice_number'],
                'sales_pharmacy_invoice_unique'
            );
        });

        // Medicine batches
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropUnique(
                'medicine_batches_medicine_id_batch_number_unique'
            );

            $table->unique(
                ['pharmacy_id', 'medicine_id', 'batch_number'],
                'batches_pharmacy_medicine_number_unique'
            );
        });

        // Daily cash closings
        Schema::table('cash_closings', function (Blueprint $table) {
            $table->dropUnique('cash_closings_closing_date_unique');

            $table->unique(
                ['pharmacy_id', 'closing_date'],
                'cash_closings_pharmacy_date_unique'
            );
        });

        // Payment reconciliations
        Schema::table('payment_reconciliations', function (Blueprint $table) {
            $table->unique(
                [
                    'pharmacy_id',
                    'reconciliation_date',
                    'payment_method',
                    'transaction_type',
                ],
                'payment_recon_pharmacy_unique'
            );
        });
    }

    public function down(): void
    {
        // Reverse payment reconciliation constraint
        Schema::table('payment_reconciliations', function (Blueprint $table) {
            $table->dropUnique('payment_recon_pharmacy_unique');
        });

        // Reverse cash closings
        Schema::table('cash_closings', function (Blueprint $table) {
            $table->dropUnique('cash_closings_pharmacy_date_unique');
            $table->unique('closing_date', 'cash_closings_closing_date_unique');
        });

        // Reverse medicine batches
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropUnique('batches_pharmacy_medicine_number_unique');
            $table->unique(
                ['medicine_id', 'batch_number'],
                'medicine_batches_medicine_id_batch_number_unique'
            );
        });

        // Reverse sales
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique('sales_pharmacy_invoice_unique');
            $table->unique('invoice_number', 'sales_invoice_number_unique');
        });

        // Reverse purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique('purchases_pharmacy_number_unique');
            $table->unique(
                'purchase_number',
                'purchases_purchase_number_unique'
            );
        });

        // Reverse medicines
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropUnique('medicines_pharmacy_barcode_unique');
            $table->unique('barcode', 'medicines_barcode_unique');
        });

        // Reverse dosage forms
        Schema::table('dosage_forms', function (Blueprint $table) {
            $table->dropUnique('dosage_forms_pharmacy_name_unique');
            $table->unique('name', 'dosage_forms_name_unique');
        });

        // Reverse categories
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_pharmacy_name_unique');
            $table->unique('name', 'categories_name_unique');
        });
    }
};
