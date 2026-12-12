<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Utils\Enums\TagFacet;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\JoinClause;
use Spatie\Tags\Tag;

class AdminTagStatsController extends Controller
{
    public function index(): View
    {
        $this->authorize('system');

        $tags = Tag::query()
            ->select('tags.*')
            ->selectRaw('COUNT(taggables.taggable_id) as usage_count')
            ->leftJoin('taggables', function (JoinClause $join): void {
                $join->on('tags.id', '=', 'taggables.tag_id')
                    ->where('taggable_type', Pet::class);
            })
            ->groupBy('tags.id')
            ->orderByDesc('usage_count')
            ->get();

        return view('admin.tags.stats', [
            'tags' => $tags,
            'facets' => $tags
                ->mapWithKeys(fn (Tag $tag): array => [
                    $tag->id => TagFacet::fromType($tag->type)->label(),
                ])
                ->all(),
            'stats' => [
                'total' => $tags->count(),
                'used' => $tags->where('usage_count', '>', 0)->count(),
                'unused' => $tags->where('usage_count', 0)->count(),
                'taggings' => (int) $tags->sum('usage_count'),
            ],
        ]);
    }
}
