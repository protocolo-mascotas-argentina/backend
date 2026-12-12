<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Booklet;
use App\Services\PageHits\PageHitTracker;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReadBookletController extends Controller
{
    public function __construct(
        private PageHitTracker $pageHitTracker,
        private SEOManager $seoManager,
    ) {
        // ...
    }

    public function __invoke(Request $request, Booklet $booklet)
    {
        $this->seoManager->apply("Guía: {$booklet->name}", $booklet->getThumbnailUrl());

        if ($booklet->isMembersOnly() && auth()->guest()) {
            return view('store.booklets.locked', ['booklet' => $booklet]);
        }

        $content = Storage::get("/store/booklets/{$booklet->filename}.md");

        if (is_null($content)) {
            abort(404);
        }

        $this->pageHitTracker->hit($booklet->slug);

        return view('store.booklets.read', ['content' => $content, 'booklet' => $booklet]);
    }

    public function show() {}
}
