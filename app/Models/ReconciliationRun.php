<?php

namespace App\Models;

use App\Enums\ReconciliationRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReconciliationRun extends Model
{
    protected $fillable = [
        'triggered_by_user_id',
        'status',
        'started_at',
        'finished_at',
        'wallets_checked',
        'journals_checked',
        'findings_count',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReconciliationRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function findings(): HasMany
    {
        return $this->hasMany(ReconciliationFinding::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }
}
