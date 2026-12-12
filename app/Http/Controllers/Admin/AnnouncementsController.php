<?php

namespace App\Http\Controllers\Admin;

use App\Actions\PostAnnouncementAction;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Utils\Enums\AnnouncementType;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AnnouncementsController extends Controller
{
    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index()
    {
        $this->authorize('system');

        $announcement = Announcement::make();

        // Fetch an associative array of the enum values for the dropdown
        $typesSelect = AnnouncementType::cases();

        return view('admin.announcements.index', [
            'announcement' => $announcement,
            'typesSelect' => $typesSelect,
        ]);
    }

    /**
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, PostAnnouncementAction $postAnnouncementAction)
    {
        $this->authorize('system');

        // Validate the 'type' against the AnnouncementType enum
        $this->validate($request, [
            'type' => ['required', 'string', 'in:'.implode(',', array_column(AnnouncementType::cases(), 'value'))],
            'message' => 'string|required',
            'duration' => 'integer|required|min:0',
        ]);

        activity()
            ->causedBy(auth()->user())
            ->withProperties(['type' => 'info'])
            ->log('hizo un anuncio general');

        $type = $request->input('type');
        $message = $request->input('message');
        $duration = $request->input('duration');

        $postAnnouncementAction->execute($type, $message, $duration);

        return redirect()->back();
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function edit(Announcement $announcement)
    {
        $this->authorize('system');

        return view('admin.announcements.index', ['announcement' => $announcement]);
    }

    /**
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function update(Announcement $announcement, Request $request)
    {
        $this->authorize('system');

        // Validate the 'type' against the AnnouncementType enum
        $this->validate($request, [
            'type' => ['required', 'string', 'in:'.implode(',', array_column(AnnouncementType::cases(), 'value'))],
            'message' => 'string|required',
            'duration' => 'integer|required|min:0',
        ]);

        $durationInMinutes = (int) $request->duration;

        $announcement->fill($request->all());

        $announcement->end_date = Carbon::now()->addMinutes($durationInMinutes);

        $announcement->save();

        return redirect()->back();
    }
}
