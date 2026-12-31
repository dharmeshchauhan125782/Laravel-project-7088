<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    public const STATUS_VALID = 'valid';
    public const STATUS_REVOKED = 'revoked';

    protected $guarded = ['*'];

    protected $casts = [
        'event_date' => 'date',
        'issued_at' => 'datetime',
        'reissued_at' => 'datetime',
        'revoked_at' => 'datetime',
        'reissue_count' => 'integer',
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

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isValid(): bool
    {
        return $this->status === self::STATUS_VALID;
    }

    public function isRevoked(): bool
    {
        return $this->status === self::STATUS_REVOKED;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isRevoked() ? 'Revoked' : 'Valid';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->isRevoked() ? 'status-cancelled' : 'status-completed';
    }

    public function getIssuedDateLabelAttribute(): string
    {
        return $this->issued_at?->format('d M Y') ?? '—';
    }

    public function getEventDateLabelAttribute(): string
    {
        return $this->event_date?->format('d M Y') ?? '—';
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_VALID);
    }

    public function scopeRevoked(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REVOKED);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! filled($term)) {
            return $query;
        }

        $term = addcslashes(trim($term), '%_\\');

        return $query->where(function (Builder $q) use ($term) {
            $q->where('student_name', 'like', "%{$term}%")
              ->orWhere('certificate_number', 'like', "%{$term}%")
              ->orWhere('event_name', 'like', "%{$term}%");
        });
    }

    public static function generateNumber(CulturalEvent $event): string
    {
        $year = ($event->event_date ?? now())->format('Y');
        $eventPart = str_pad((string) $event->id, 4, '0', STR_PAD_LEFT);

        do {
            $suffix = strtoupper(Str::random(6));
            $number = "CEMS-{$year}-E{$eventPart}-{$suffix}";
        } while (static::where('certificate_number', $number)->exists());

        return $number;
    }
}
