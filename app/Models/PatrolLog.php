<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatrolLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'guard_id',
        'checkpoint_id',
        'patrol_assignment_id',
        'patrol_schedule_id',
        'patrol_schedule_assignment_id',
        'qr_payload',
        'guard_latitude',
        'guard_longitude',
        'distance_meters',
        'status',
        'checkpoint_status',
        'failure_reason',
        'pre_scan_checklist',
        'pre_scan_checklist_completed',
        'checklist_completed',
        'scanned_at',
    ];

    protected $casts = [
        'guard_latitude' => 'float',
        'guard_longitude' => 'float',
        'distance_meters' => 'float',
        'pre_scan_checklist' => 'array',
        'pre_scan_checklist_completed' => 'boolean',
        'checklist_completed' => 'boolean',
        'scanned_at' => 'datetime',
    ];

    public function guardUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_id');
    }

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(Checkpoint::class);
    }

    public function patrolAssignment(): BelongsTo
    {
        return $this->belongsTo(PatrolAssignment::class);
    }

    public function patrolSchedule(): BelongsTo
    {
        return $this->belongsTo(PatrolSchedule::class);
    }

    public function patrolScheduleAssignment(): BelongsTo
    {
        return $this->belongsTo(PatrolScheduleAssignment::class);
    }

    public function checklistResponses(): HasMany
    {
        return $this->hasMany(ChecklistResponse::class);
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }
}
