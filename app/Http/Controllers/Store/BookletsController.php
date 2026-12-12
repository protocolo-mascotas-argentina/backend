<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Booklet;
use App\Utils\SEO\SEOManager;

class BookletsController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        $seoManager->apply('📒 Guías Rápidas', asset('/storage/site/opengraph/guias-rapidas.png'));
    }

    public function index()
    {
        $booklets = Booklet::orderBy('position', 'asc')
            ->orderBy('updated_at', 'desc')
            ->orderBy('created_at', 'asc')->get();

        return view('store.booklets.index', ['booklets' => $booklets]);
    }

    public function show() {}
}
