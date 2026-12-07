<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->restrictOnDelete();
            $table->string('direction', 10);
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('description')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ledger_transaction_id', 'direction']);
            $table->index(['ledger_account_id', 'created_at']);
            $table->index(['currency', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
