<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatrolAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'guard_id',
        'checkpoint_id',
        'assignment_date',
        'shift_label',
        'window_start',
        'window_end',
        'notes',
    ];

    protected $casts = [
        'assignment_date' => 'date',
    ];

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
        return $this->hasMany(PatrolLog::class);
    }
}
