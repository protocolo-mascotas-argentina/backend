<?php

namespace App\Http\Controllers\Networks;

use App\Http\Controllers\Controller;
use App\Models\InstagramAccount;
use App\Utils\SEO\SEOManager;

class InstagramAccountsController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        $seoManager->apply('📒 Directorio de Redes y Grupos', asset('/storage/site/opengraph/directorio.png'));
    }

    public function index()
    {
        $instagramAccounts = InstagramAccount::orderBy('relevance', 'desc')->get();

        return view('networks.instagram.index', ['instagramAccounts' => $instagramAccounts]);
    }
}
