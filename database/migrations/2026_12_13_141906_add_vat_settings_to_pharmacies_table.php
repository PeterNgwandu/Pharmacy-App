<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->boolean('is_vat_registered')
                ->default(false)
                ->after('is_active');

            $table->string('vat_number', 50)
                ->nullable()
                ->after('is_vat_registered');

            $table->string('vat_pricing_mode', 20)
                ->default('inclusive')
                ->after('vat_number');

            $table->decimal('vat_rate', 5, 2)
                ->default(18.00)
                ->after('vat_pricing_mode');

            $table->date('vat_effective_from')
                ->nullable()
                ->after('vat_rate');
        });
    }

    public function down(): void
    {
        $columns = [
            'is_vat_registered',
            'vat_number',
            'vat_pricing_mode',
            'vat_rate',
            'vat_effective_from',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('pharmacies', $column)) {
                Schema::table('pharmacies', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
