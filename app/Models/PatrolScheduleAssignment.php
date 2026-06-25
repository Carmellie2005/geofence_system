<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatrolScheduleAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'patrol_schedule_id',
        'guard_id',
        'checkpoint_id',
        'sequence_order',
        'window_start',
        'window_end',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function patrolSchedule(): BelongsTo
    {
        return $this->belongsTo(PatrolSchedule::class);
    }

    public function guardUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_id');
    }

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class);
    }

    public function patrolLogs(): HasMany
    {
        return $this->hasMany(PatrolLog::class, 'patrol_schedule_assignment_id');
    }
}
