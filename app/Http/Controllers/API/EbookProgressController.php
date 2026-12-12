<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\UserEbookProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EbookProgressController extends Controller
{
    /**
     * Get current progress for an ebook.
     */
    public function get(Ebook $ebook): JsonResponse
    {
        $progress = UserEbookProgress::where('user_id', auth()->id())
            ->where('ebook_id', $ebook->id)
            ->first();

        if (! $progress) {
            return response()->json([
                'status' => 'not_started',
                'scroll_position' => 0,
                'reading_time_seconds' => 0,
                'current_chapter_id' => null,
            ]);
        }

        return response()->json([
            'status' => $progress->status->value,
            'scroll_position' => $progress->scroll_position,
            'reading_time_seconds' => $progress->reading_time_seconds,
            'reading_time_formatted' => $progress->getReadingTimeFormatted(),
            'current_chapter_id' => $progress->current_chapter_id,
            'current_chapter' => $progress->getCurrentChapter(),
            'started_at' => $progress->started_at?->toIso8601String(),
            'last_read_at' => $progress->last_read_at?->toIso8601String(),
            'completed_at' => $progress->completed_at?->toIso8601String(),
        ]);
    }

    /**
     * Update reading progress.
     */
    public function update(Request $request, Ebook $ebook): JsonResponse
    {
        $validated = $request->validate([
            'chapter_id' => ['nullable', 'string', 'max:255'],
            'scroll_position' => ['nullable', 'integer', 'min:0', 'max:100'],
            'additional_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
        ]);

        $progress = UserEbookProgress::getOrCreate(auth()->user(), $ebook);

        $progress->updateProgress(
            chapterId: $validated['chapter_id'] ?? null,
            scrollPosition: $validated['scroll_position'] ?? null,
            additionalSeconds: $validated['additional_seconds'] ?? null
        );

        return response()->json([
            'success' => true,
            'status' => $progress->status->value,
            'scroll_position' => $progress->scroll_position,
            'reading_time_seconds' => $progress->reading_time_seconds,
            'reading_time_formatted' => $progress->getReadingTimeFormatted(),
        ]);
    }

    /**
     * Mark ebook as completed.
     */
    public function markComplete(Ebook $ebook): JsonResponse
    {
        $progress = UserEbookProgress::getOrCreate(auth()->user(), $ebook);
        $progress->markAsCompleted();

        return response()->json([
            'success' => true,
            'status' => $progress->status->value,
            'completed_at' => $progress->completed_at->toIso8601String(),
        ]);
    }
}
