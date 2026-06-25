<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardSelfieVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'guard_id',
        'image_path',
        'face_verified',
        'face_match_score',
        'face_match_threshold',
        'captured_at',
    ];

    protected $casts = [
        'face_verified' => 'boolean',
        'face_match_score' => 'float',
        'face_match_threshold' => 'float',
        'captured_at' => 'datetime',
    ];

    public function guardUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guard_id');
    }
}
