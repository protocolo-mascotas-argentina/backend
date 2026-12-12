<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Spatie\Activitylog\Models\Activity;

class SystemActivityController extends Controller
{
    /**
     * @return Factory|View
     */
    public function index()
    {
        $this->authorize('view system activity');

        logger()->info('Viewed System Activity');

        $activities = Activity::orderBy('created_at', 'desc')->simplePaginate(100);

        return view('admin.system.activity', ['activities' => $activities]);
    }

    /**
     * @return Factory|View
     */
    public function byuser(User $user)
    {
        $this->authorize('view system activity');

        logger()->info("Viewed per User System Activity UID={$user->id}");

        $activities = Activity::causedBy($user)->orderBy('created_at', 'desc')->simplePaginate(300);

        return view('admin.system.activity', ['activities' => $activities, 'absolute_timestamps' => true]);
    }
}
