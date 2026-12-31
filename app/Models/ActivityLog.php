<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const MODULES = [
        'auth' => 'Authentication',
        'users' => 'Users',
        'events' => 'Events',
        'posters' => 'Event Posters',
        'registrations' => 'Registrations',
        'attendance' => 'Attendance',
        'certificates' => 'Certificates',
        'feedback' => 'Feedback & Reviews',
    ];

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'module',
        'description',
        'subject_type',
        'subject_id',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->user_role) {
            'admin' => 'role-admin',
            'organizer' => 'role-organizer',
            'student' => 'role-student',
            default => 'status-completed',
        };
    }

    public function getModuleLabelAttribute(): string
    {
        return self::MODULES[$this->module] ?? ucfirst($this->module);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! filled($term)) {
            return $query;
        }

        $term = addcslashes(trim($term), '%_\\');

        return $query->where(function (Builder $q) use ($term) {
            $q->where('description', 'like', "%{$term}%")
              ->orWhere('user_name', 'like', "%{$term}%")
              ->orWhere('action', 'like', "%{$term}%")
              ->orWhere('module', 'like', "%{$term}%");
        });
    }

    public function scopeRole(Builder $query, ?string $role): Builder
    {
        return filled($role) ? $query->where('user_role', $role) : $query;
    }

    public function scopeAction(Builder $query, ?string $action): Builder
    {
        return filled($action) ? $query->where('action', $action) : $query;
    }

    public function scopeModule(Builder $query, ?string $module): Builder
    {
        return filled($module) ? $query->where('module', $module) : $query;
    }

    public function scopeUserId(Builder $query, $userId): Builder
    {
        return filled($userId) ? $query->where('user_id', (int) $userId) : $query;
    }

    public function scopeDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if (filled($from)) {
            $query->whereDate('created_at', '>=', $from);
        }
        if (filled($to)) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query;
    }
}
