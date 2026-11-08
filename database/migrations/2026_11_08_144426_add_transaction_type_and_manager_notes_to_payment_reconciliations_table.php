<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_reconciliations', function (Blueprint $table) {

            $table->string('transaction_type', 30)
                ->after('payment_method');

            $table->text('manager_notes')
                ->nullable()
                ->after('notes');

        });
    }

    public function down(): void
    {
        Schema::table('payment_reconciliations', function (Blueprint $table) {

            $table->dropColumn([
                'transaction_type',
                'manager_notes',
            ]);

        });
    }
};