<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledger_transactions', function (Blueprint $table) {
            $table->foreignId('reverses_ledger_transaction_id')
                ->nullable()
                ->after('posted_at')
                ->constrained('ledger_transactions')
                ->restrictOnDelete();

            // One compensating journal per original posted transaction.
            $table->unique('reverses_ledger_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('ledger_transactions', function (Blueprint $table) {
            // Drop FK first — MySQL/MariaDB uses the unique index for the constraint.
            $table->dropForeign(['reverses_ledger_transaction_id']);
            $table->dropUnique(['reverses_ledger_transaction_id']);
            $table->dropColumn('reverses_ledger_transaction_id');
        });
    }
};
