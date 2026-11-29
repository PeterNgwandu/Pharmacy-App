
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use RuntimeException;

return new class extends Migration
{
    /**
     * Tables owned by a pharmacy.
     */
    private array $tables = [
        'categories',
        'dosage_forms',
        'medicines',
        'medicine_batches',
        'stock_movements',
        'suppliers',
        'purchases',
        'purchase_items',
        'supplier_payments',
        'sales',
        'sale_items',
        'sale_item_batches',
        'payments',
        'cash_closings',
        'payment_reconciliations',
    ];

    public function up(): void
    {
        // Find the default pharmacy
        $pharmacyId = DB::table('pharmacies')
            ->where('code', 'MAIN')
            ->value('id');

        if (!$pharmacyId) {
            throw new RuntimeException(
                'Main Pharmacy was not found. Run PharmacySeeder first.'
            );
        }

        // Phase 1: Add nullable pharmacy_id columns
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('pharmacy_id')->nullable();
            });
        }

        // Phase 2: Assign all existing records to Main Pharmacy
        foreach ($this->tables as $tableName) {
            DB::table($tableName)
                ->whereNull('pharmacy_id')
                ->update([
                    'pharmacy_id' => $pharmacyId,
                ]);
        }

        // Phase 3: Make pharmacy_id mandatory and add foreign keys
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('pharmacy_id')
                    ->nullable(false)
                    ->change();

                $table->foreign('pharmacy_id')
                    ->references('id')
                    ->on('pharmacies')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['pharmacy_id']);
                $table->dropColumn('pharmacy_id');
            });
        }
    }
};
