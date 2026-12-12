<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\ReviewList;
use App\Services\ReviewList\ReviewListWorkbench;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Every action of the list page answers the same way: the page's own fetch
 * gets a message and the sections to swap, a plain form post gets the usual
 * redirect with a flash, so the page keeps working without JavaScript.
 */
trait RespondsToReviewListWorkbench
{
    /**
     * @param  'success'|'error'  $level
     * @param  array<string, mixed>  $extra  Flashed on a redirect, sent as is to the page.
     */
    protected function workbenchResponse(
        Request $request,
        ReviewList $reviewList,
        string $message,
        string $level = 'success',
        array $extra = [],
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'level' => $level,
                'message' => $message,
                'sections' => app(ReviewListWorkbench::class)->sections($reviewList),
                ...$extra,
            ]);
        }

        $redirect = redirect()->route('admin.review-lists.show', $reviewList)->with($level, $message);

        foreach ($extra as $key => $value) {
            $redirect->with($key, $value);
        }

        return $redirect;
    }
}
