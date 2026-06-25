<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_GUARD = 'guard';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'google_id',
        'google_avatar',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function patrolAssignments(): HasMany
    {
        return $this->hasMany(PatrolAssignment::class, 'guard_id');
    }

    public function patrolLogs(): HasMany
    {
        return $this->hasMany(PatrolLog::class, 'guard_id');
    }

    public function patrolSchedulesCreated(): HasMany
    {
        return $this->hasMany(PatrolSchedule::class, 'created_by');
    }

    public function patrolScheduleAssignments(): HasMany
    {
        return $this->hasMany(PatrolScheduleAssignment::class, 'guard_id');
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'guard_id');
    }

    public function selfieVerifications(): HasMany
    {
        return $this->hasMany(GuardSelfieVerification::class, 'guard_id');
    }

    public function faceEnrollments(): HasMany
    {
        return $this->hasMany(GuardFaceEnrollment::class, 'guard_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isGuard(): bool
    {
        return $this->role === self::ROLE_GUARD;
    }
}
