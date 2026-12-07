<?php

namespace App\Models;

use App\Enums\ReconciliationFindingCode;
use App\Enums\ReconciliationFindingSeverity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReconciliationFinding extends Model
{
    protected $fillable = [
        'reconciliation_run_id',
        'severity',
        'code',
        'entity_type',
        'entity_id',
        'message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'severity' => ReconciliationFindingSeverity::class,
            'code' => ReconciliationFindingCode::class,
            'context' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ReconciliationRun::class, 'reconciliation_run_id');
    }
}
