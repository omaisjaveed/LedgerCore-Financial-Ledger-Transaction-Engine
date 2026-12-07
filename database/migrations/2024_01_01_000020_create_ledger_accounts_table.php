<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('type', 20);
            $table->string('currency', 3);
            $table->string('status', 20);
            $table->timestamps();

            $table->index(['type', 'currency']);
            $table->index(['status', 'currency']);
            $table->unique(['wallet_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_accounts');
    }
};
