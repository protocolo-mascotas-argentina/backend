<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Prayers\PrayersListQuery;
use App\Services\Prayers\PrayersListTextBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PrayersListController extends Controller
{
    public function __construct(
        protected PrayersListTextBuilder $textBuilder,
        protected PrayersListQuery $query
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view form submissions');

        $lostPets = $this->query->activeOptedIn();

        $prayersText = $this->textBuilder->build($lostPets);

        return view('admin.prayers-list.index', [
            'pets' => $lostPets,
            'prayersText' => $prayersText,
        ]);
    }
}
