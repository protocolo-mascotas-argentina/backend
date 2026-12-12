<?php

namespace App\Http\Controllers;

use App\Services\Feed\FeedFormatter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class FeedController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        if (! is_null($user)) {
            activity()
                ->causedBy($user)
                ->withProperties([
                    'type' => 'info',
                ])
                ->log('visitó el feed de noticias');
        }

        return view('feed.index');
    }

    public function fetch(Request $request): JsonResponse
    {
        $cursor = $request->get('cursor'); // null on first page
        $cacheKey = 'feed_page_'.($cursor ?? 'first');

        $formatted = Cache::remember($cacheKey, now()->addSeconds(60), function () use ($cursor) {
            $query = Activity::with('causer', 'subject')
                ->where('created_at', '>=', Carbon::parse('2025-06-01'))
                ->latest();

            $activities = $cursor
                ? $query->cursorPaginate(10, ['*'], 'cursor', $cursor)
                : $query->cursorPaginate(10);

            $formatter = new FeedFormatter;
            $formattedData = $activities->map(fn ($activity) => $formatter->format($activity));

            return [
                'data' => $formattedData,
                'next_page_url' => $activities->nextPageUrl(),
            ];
        });

        return response()->json($formatted);
    }
}
