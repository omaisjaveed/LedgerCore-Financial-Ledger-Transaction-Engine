<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('triggered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('wallets_checked')->default(0);
            $table->unsignedInteger('journals_checked')->default(0);
            $table->unsignedInteger('findings_count')->default(0);
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->index(['status', 'finished_at']);
        });

        Schema::create('reconciliation_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reconciliation_run_id')->constrained()->cascadeOnDelete();
            $table->string('severity', 20);
            $table->string('code', 64);
            $table->string('entity_type', 64);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('message');
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['reconciliation_run_id', 'code']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_findings');
        Schema::dropIfExists('reconciliation_runs');
    }
};
