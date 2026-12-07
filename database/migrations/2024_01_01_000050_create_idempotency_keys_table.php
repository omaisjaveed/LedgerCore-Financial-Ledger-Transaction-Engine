<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('operation', 64);
            $table->string('key', 128);
            $table->string('request_hash', 64);
            $table->string('status', 20);
            $table->foreignId('ledger_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->json('response_body')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'operation', 'key']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
