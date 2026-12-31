<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Centralized, read-only audit logger.
 * Never stores passwords, tokens, API keys, or sensitive session data.
 */
class ActivityLogger
{
    public static function log(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        ?User $actor = null
    ): ?ActivityLog {
        try {
            $user = $actor ?? auth()->user();
            $role = $user?->role?->value ?? 'system';
            $cleanDescription = self::sanitize($description);

            return ActivityLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System',
                'user_role' => $role,
                'action' => mb_substr(trim($action), 0, 60),
                'module' => mb_substr(trim($module), 0, 40),
                'description' => mb_substr($cleanDescription, 0, 500),
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'ip_address' => app()->runningInConsole() && ! request()?->ip() ? null : request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            // Audit logging should never crash a primary user action.
            report($e);

            return null;
        }
    }

    private static function sanitize(string $text): string
    {
        $patterns = [
            '/(password|token|secret|api_key|authorization)\s*[:=]\s*\S+/i',
        ];

        $clean = preg_replace($patterns, '$1=[REDACTED]', $text) ?? $text;

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }
}
