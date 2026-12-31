<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventFeedback extends Model
{
    protected $table = 'event_feedback';

    protected $fillable = [
        'overall_rating',
        'organization_rating',
        'management_rating',
        'experience_rating',
        'review',
        'suggestions',
    ];

    protected $casts = [
        'overall_rating' => 'integer',
        'organization_rating' => 'integer',
        'management_rating' => 'integer',
        'experience_rating' => 'integer',
        'is_hidden' => 'boolean',
        'moderated_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(CulturalEvent::class, 'cultural_event_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function getEditDeadlineAttribute()
    {
        return $this->created_at?->copy()->addDays((int) config('events.feedback_edit_days', 7));
    }

    public function isWithinEditWindow(): bool
    {
        $deadline = $this->edit_deadline;

        return $deadline !== null && now()->lte($deadline);
    }

    public function getSentimentLabelAttribute(): string
    {
        return match (true) {
            $this->overall_rating >= 4 => 'Positive',
            $this->overall_rating === 3 => 'Neutral',
            default => 'Negative',
        };
    }

    public function getSentimentClassAttribute(): string
    {
        return match (true) {
            $this->overall_rating >= 4 => 'status-completed',
            $this->overall_rating === 3 => 'approval-pending',
            default => 'status-cancelled',
        };
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    public function scopeRating(Builder $query, ?string $rating): Builder
    {
        $value = (int) $rating;

        return ($value >= 1 && $value <= 5) ? $query->where('overall_rating', $value) : $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! filled($term)) {
            return $query;
        }

        $term = addcslashes(trim($term), '%_\\');

        return $query->where(function (Builder $q) use ($term) {
            $q->whereHas('event', fn (Builder $eq) => $eq->where('event_name', 'like', "%{$term}%"))
              ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
              ->orWhere('review', 'like', "%{$term}%");
        });
    }
}
