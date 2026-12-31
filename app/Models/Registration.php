<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Registration extends Model
{
    public const QR_PREFIX = 'CEMS:';

    // Nothing here is mass-assignable from user input; the RegistrationService sets every field.
    protected $guarded = ['*'];

    /** @var array<string, string> */
    protected $casts = [
        'status' => RegistrationStatus::class,
        'waitlisted_at' => 'datetime',
        'promoted_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'attended_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(CulturalEvent::class, 'cultural_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function certificate(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function feedback(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EventFeedback::class);
    }

    public function isEligibleForCertificate(): bool
    {
        return $this->isConfirmed() && $this->hasAttended();
    }

    public function isConfirmed(): bool
    {
        return $this->status === RegistrationStatus::Confirmed;
    }

    public function isWaitlisted(): bool
    {
        return $this->status === RegistrationStatus::Waitlisted;
    }

    public function isCancelled(): bool
    {
        return $this->status === RegistrationStatus::Cancelled;
    }

    public function hasAttended(): bool
    {
        return $this->attended_at !== null;
    }

    /** 1-based place in the waitlist (null when not waitlisted). */
    public function getWaitlistPositionAttribute(): ?int
    {
        if (! $this->isWaitlisted()) {
            return null;
        }

        return 1 + static::query()
            ->where('cultural_event_id', $this->cultural_event_id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->where(function (Builder $q) {
                $q->where('waitlisted_at', '<', $this->waitlisted_at)
                  ->orWhere(fn (Builder $q2) => $q2->where('waitlisted_at', $this->waitlisted_at)->where('id', '<', $this->id));
            })->count();
    }

    /** The string encoded in the QR image. */
    public function getQrPayloadAttribute(): ?string
    {
        return $this->qr_token ? self::QR_PREFIX . $this->qr_token : null;
    }

    /** Short human-readable code printed under the QR (for manual entry). */
    public function getTicketCodeAttribute(): ?string
    {
        return $this->qr_token ? strtoupper(substr($this->qr_token, 0, 8)) : null;
    }

    public static function newToken(): string
    {
        do {
            $token = Str::random(40);
        } while (static::where('qr_token', $token)->exists());

        return $token;
    }

    /** Accepts the raw scanned text, with or without the CEMS: prefix. */
    public static function normalizeToken(string $scanned): string
    {
        $scanned = trim($scanned);

        return Str::startsWith($scanned, self::QR_PREFIX) ? substr($scanned, strlen(self::QR_PREFIX)) : $scanned;
    }
}
