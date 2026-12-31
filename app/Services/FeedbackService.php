<?php

namespace App\Services;

use App\Models\EventFeedback;
use Illuminate\Database\Eloquent\Builder;

class FeedbackService
{
    /**
     * Compute real database statistics for a feedback query scope.
     *
     * @return array<string, mixed>
     */
    public function stats(Builder $query): array
    {
        $base = clone $query;

        $summary = (clone $base)
            ->selectRaw('
                COUNT(*) AS total,
                AVG(overall_rating) AS avg_overall,
                AVG(organization_rating) AS avg_organization,
                AVG(management_rating) AS avg_management,
                AVG(experience_rating) AS avg_experience,
                SUM(CASE WHEN overall_rating >= 4 THEN 1 ELSE 0 END) AS positive,
                SUM(CASE WHEN overall_rating = 3 THEN 1 ELSE 0 END) AS neutral,
                SUM(CASE WHEN overall_rating <= 2 THEN 1 ELSE 0 END) AS negative
            ')
            ->toBase()
            ->first();

        $total = (int) ($summary->total ?? 0);

        $rawDistribution = (clone $base)
            ->selectRaw('overall_rating, COUNT(*) AS c')
            ->groupBy('overall_rating')
            ->toBase()
            ->pluck('c', 'overall_rating');

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $count = (int) ($rawDistribution[$star] ?? 0);
            $distribution[$star] = [
                'count' => $count,
                'percent' => $total > 0 ? round($count / $total * 100, 1) : 0,
            ];
        }

        return [
            'total' => $total,
            'avg_overall' => $total > 0 ? round((float) $summary->avg_overall, 2) : 0,
            'avg_organization' => $total > 0 ? round((float) $summary->avg_organization, 2) : 0,
            'avg_management' => $total > 0 ? round((float) $summary->avg_management, 2) : 0,
            'avg_experience' => $total > 0 ? round((float) $summary->avg_experience, 2) : 0,
            'positive' => (int) ($summary->positive ?? 0),
            'neutral' => (int) ($summary->neutral ?? 0),
            'negative' => (int) ($summary->negative ?? 0),
            'distribution' => $distribution,
        ];
    }

    public function scopeVisibleForOrganizer(int $organizerId): Builder
    {
        return EventFeedback::query()
            ->visible()
            ->whereHas('event', fn (Builder $q) => $q->where('organizer_id', $organizerId));
    }
}
