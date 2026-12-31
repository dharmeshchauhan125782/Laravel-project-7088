<?php

namespace App\Http\Controllers;

use App\Models\CulturalEvent;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAnalytics', CulturalEvent::class);

        return view('analytics.index', ['categories' => CulturalEvent::CATEGORIES]);
    }

    /** JSON consumed by Chart.js; re-fetched whenever a filter changes. */
    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', CulturalEvent::class);

        $filters = $request->validate([
            'days' => ['nullable', Rule::in(['7', '30', '90', '365', '0'])],
            'category' => ['nullable', Rule::in(CulturalEvent::CATEGORIES)],
        ]);

        $days = (int) ($filters['days'] ?? 30);

        return response()->json(
            (new AnalyticsService($request->user(), $days ?: null, $filters['category'] ?? null))->all()
        );
    }
}
