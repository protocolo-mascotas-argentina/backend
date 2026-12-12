<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JobRunStatus;
use App\Http\Controllers\Controller;
use App\Models\JobRun;
use App\Services\Queue\JobRunHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobRunsController extends Controller
{
    public function index(JobRunHistory $history): View
    {
        $this->authorize('system');

        return view('admin.system.job-runs', [
            'jobs' => $history->summary(),
            'retentionDays' => JobRun::RETENTION_DAYS,
        ]);
    }

    public function show(Request $request, JobRunHistory $history): View
    {
        $this->authorize('system');

        $job = (string) $request->query('job', '');
        abort_if($job === '', 404);

        $status = JobRunStatus::tryFrom((string) $request->query('status', ''));

        return view('admin.system.job-runs-show', [
            'job' => $job,
            'shortJob' => class_basename($job),
            'status' => $status,
            'statuses' => JobRunStatus::cases(),
            'runs' => $history->runs($job, $status),
            'lastRun' => $history->latestRuns([$job])->get($job),
        ]);
    }
}
