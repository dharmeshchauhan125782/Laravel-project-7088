<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\RegistrationStatus;
use Database\Factories\CulturalEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class CulturalEvent extends Model
{
    /** @use HasFactory<CulturalEventFactory> */
    use HasFactory;

    public const CATEGORIES = [
        'Music',
        'Dance',
        'Drama',
        'Cultural Festival',
        'Art Exhibition',
        'Traditional Celebration',
        'Singing Competition',
        'Other',
    ];

    public const STATUSES = ['Upcoming', 'Completed', 'Cancelled'];

    protected $fillable = [
        'event_name',
        'category',
        'description',
        'event_date',
        'start_time',
        'end_time',
        'venue',
        'organizer_name',
        'contact_email',
        'contact_number',
        'status',
        'capacity',
    ];

    // organizer_id, approval_status, reviewed_by, reviewed_at and rejection_reason are
    // deliberately NOT fillable: they are set only by the controller/approval workflow,
    // so nobody can approve their own event through a crafted form post.

    protected $casts = [
        'event_date' => 'date',
        'capacity' => 'integer',
        'approval_status' => ApprovalStatus::class,
        'reviewed_at' => 'datetime',
    ];

    /** Fields whose change forces an organizer's event back through approval. */
    public const MATERIAL_FIELDS = [
        'event_name', 'category', 'description', 'event_date', 'start_time', 'end_time', 'venue',
    ];

    /* ---------- Relationships ---------- */

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'cultural_event_id');
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Confirmed->value);
    }

    public function waitlist(): HasMany
    {
        return $this->registrations()
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')->orderBy('id');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'cultural_event_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(EventFeedback::class, 'cultural_event_id');
    }

    public function visibleFeedback(): HasMany
    {
        return $this->feedback()->where('is_hidden', false);
    }

    /* ---------- Posters ---------- */

    public function hasPoster(): bool
    {
        return filled($this->poster_path)
            && str_starts_with($this->poster_path, 'posters/')
            && ! str_contains($this->poster_path, '..')
            && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->poster_path);
    }

    public function getPosterUrlAttribute(): ?string
    {
        if (! $this->hasPoster()) {
            return null;
        }

        // Uses current request host + base path via asset(), matching `/storage/posters/filename.ext`.
        return asset('storage/' . ltrim((string) $this->poster_path, '/'));
    }

    public function isCompleted(): bool
    {
        return $this->status === 'Completed'
            || ($this->status !== 'Cancelled' && $this->ends_at->isPast());
    }

    /* ---------- Seats / registration state ---------- */

    /** Seats currently held. Uses the withSeatCounts() value when it was eager loaded. */
    public function getSeatsTakenAttribute(): int
    {
        return (int) ($this->attributes['confirmed_count'] ?? $this->confirmedRegistrations()->count());
    }

    public function getWaitlistCountAttribute(): int
    {
        return (int) ($this->attributes['waitlisted_count'] ?? $this->waitlist()->count());
    }

    public function getSeatsLeftAttribute(): int
    {
        return max(0, (int) $this->capacity - $this->seats_taken);
    }

    public function getIsFullAttribute(): bool
    {
        return $this->seats_left === 0;
    }

    public function getFillPercentAttribute(): int
    {
        return $this->capacity > 0 ? (int) min(100, round($this->seats_taken / $this->capacity * 100)) : 0;
    }

    public function getStartsAtAttribute(): Carbon
    {
        return $this->event_date->copy()->setTimeFromTimeString((string) $this->start_time);
    }

    public function getEndsAtAttribute(): Carbon
    {
        return $this->event_date->copy()->setTimeFromTimeString((string) $this->end_time);
    }

    public function isApproved(): bool
    {
        return $this->approval_status === ApprovalStatus::Approved;
    }

    /** Published, still upcoming and not yet started. */
    public function isRegistrationOpen(): bool
    {
        return $this->isApproved()
            && $this->status === 'Upcoming'
            && $this->starts_at->isFuture();
    }

    public function isCheckInOpen(): bool
    {
        $opens = $this->starts_at->copy()->subHours(config('events.checkin_opens_hours_before'));
        $closes = $this->ends_at->copy()->addHours(config('events.checkin_closes_hours_after'));

        return $this->isApproved()
            && $this->status !== 'Cancelled'
            && now()->between($opens, $closes);
    }

    /** Human reason why registration is closed, or null when it is open. */
    public function registrationClosedReason(): ?string
    {
        return match (true) {
            ! $this->isApproved() => 'This event has not been published yet.',
            $this->status === 'Cancelled' => 'This event was cancelled.',
            $this->status === 'Completed' => 'This event has already taken place.',
            ! $this->starts_at->isFuture() => 'Registration closed because the event has started.',
            default => null,
        };
    }

    /* ---------- Accessors (consistent date/time formats) ---------- */

    /** Start time as HH:MM (24h) for form inputs. */
    public function getStartTimeInputAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function getEndTimeInputAttribute(): string
    {
        return substr((string) $this->end_time, 0, 5);
    }

    /** Human readable time, e.g. 06:30 PM. */
    public function getStartTimeLabelAttribute(): string
    {
        return date('h:i A', strtotime((string) $this->start_time));
    }

    public function getEndTimeLabelAttribute(): string
    {
        return date('h:i A', strtotime((string) $this->end_time));
    }

    public function getEventDateLabelAttribute(): string
    {
        return $this->event_date->format('d M Y');
    }

    public function getApprovalClassAttribute(): string
    {
        return $this->approval_status->badgeClass();
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'Upcoming' => 'status-upcoming',
            'Completed' => 'status-completed',
            'Cancelled' => 'status-cancelled',
            default => 'status-completed',
        };
    }

    /* ---------- Query scopes used by search & filters ---------- */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! filled($term)) {
            return $query;
        }

        // Escape LIKE wildcards so a search for "%" or "_" matches literally.
        $term = addcslashes($term, '%_\\');

        return $query->where(function (Builder $q) use ($term) {
            $q->where('event_name', 'like', "%{$term}%")
              ->orWhere('venue', 'like', "%{$term}%");
        });
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        return filled($category) ? $query->where('category', $category) : $query;
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return filled($status) ? $query->where('status', $status) : $query;
    }

    public function scopeOnDate(Builder $query, ?string $date): Builder
    {
        return filled($date) ? $query->whereDate('event_date', $date) : $query;
    }

    /* ---------- Visibility / ownership scopes ---------- */

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', ApprovalStatus::Approved->value);
    }

    /** Events a given user is allowed to see: published ones, plus their own (organizer) or all (admin). */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('approval_status', ApprovalStatus::Approved->value);
            if ($user?->isOrganizer()) {
                $q->orWhere('organizer_id', $user->id);
            }
        });
    }

    /** Events a user may manage (admin: all, organizer: own, others: none). */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $user->isOrganizer() ? $query->where('organizer_id', $user->id) : $query->whereRaw('1 = 0');
    }

    public function scopeApprovalStatus(Builder $query, ?string $status): Builder
    {
        return filled($status) && ApprovalStatus::tryFrom($status) ? $query->where('approval_status', $status) : $query;
    }

    public function scopeWithSeatCounts(Builder $query): Builder
    {
        return $query->withCount([
            'registrations as confirmed_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::Confirmed->value),
            'registrations as waitlisted_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::Waitlisted->value),
            'registrations as attended_count' => fn (Builder $q) => $q->whereNotNull('attended_at'),
        ]);
    }

    public function scopePosterFilter(Builder $query, ?string $filter): Builder
    {
        return match ($filter) {
            'with' => $query->whereNotNull('poster_path')->where('poster_path', '!=', ''),
            'missing' => $query->where(fn (Builder $q) => $q->whereNull('poster_path')->orWhere('poster_path', '')),
            default => $query,
        };
    }
}
