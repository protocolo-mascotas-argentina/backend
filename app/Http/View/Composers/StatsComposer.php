<?php

namespace App\Http\View\Composers;

use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\Reporting\PostCounts;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class StatsComposer
{
    protected int $lostCount;

    protected int $seenCount;

    protected int $foundCount;

    protected int $reunitedCount;

    protected int $usersCount;

    protected int $volunteersCount;

    protected int $activeFoundDogsCount;

    protected int $activeFoundCatsCount;

    /**
     * Create a new composer.
     *
     * @return void
     */
    public function __construct()
    {
        $this->lostCount = Cache::remember('stats.lost.count', 3600, function () {
            return LostPet::count();
        });
        $this->seenCount = Cache::remember('stats.seen.count', 3600, function () {
            return app(PostCounts::class)->total(PetPostKind::Seen);
        });
        $this->foundCount = Cache::remember('stats.found.count', 3600, function () {
            return FoundPet::count();
        });
        $this->reunitedCount = Cache::remember('stats.reunited.count', 3600, function () {
            return ReunitedPet::count();
        });
        $this->usersCount = Cache::remember('stats.users.registered.count', 3600, function () {
            return User::count();
        });
        $this->volunteersCount = Cache::remember('stats.users.volunteers.count', 3600, function () {
            return User::whereHas('roles', function ($query) {
                $query->where('name', '=', 'volunteer');
            })->count();
        });

        $sixMonthsAgo = Carbon::now()->subMonths(6);

        $this->activeFoundDogsCount = Cache::remember('stats.active-found-dogs.count', 3600, function () use ($sixMonthsAgo) {
            return FoundPet::query()
                ->where('species', Species::DOG->value)
                ->where('status', PostStatus::ACTIVE->value)
                ->whereDate('found_at', '>=', $sixMonthsAgo)
                ->count();
        });

        $this->activeFoundCatsCount = Cache::remember('stats.active-found-cats.count', 3600, function () use ($sixMonthsAgo) {
            return FoundPet::query()
                ->where('species', Species::CAT->value)
                ->where('status', PostStatus::ACTIVE->value)
                ->whereDate('found_at', '>=', $sixMonthsAgo)
                ->count();
        });
    }

    /**
     * Bind data to the view.
     *
     * @return void
     */
    public function compose(View $view)
    {
        $view->with([
            'lostCount' => $this->lostCount,
            'seenCount' => $this->seenCount,
            'foundCount' => $this->foundCount,
            'reunitedCount' => $this->reunitedCount,
            'usersCount' => $this->usersCount,
            'volunteersCount' => $this->volunteersCount,
            'activeFoundDogsCount' => $this->activeFoundDogsCount,
            'activeFoundCatsCount' => $this->activeFoundCatsCount,
        ]);
    }
}
