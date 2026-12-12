<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Queue\JobRunHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FailedJobsController extends Controller
{
    public function index(JobRunHistory $history)
    {
        $this->authorize('system');

        $failedJobs = DB::table('failed_jobs')
            ->orderBy('failed_at', 'desc')
            ->simplePaginate(50);

        foreach ($failedJobs->items() as $job) {
            $job->jobClass = json_decode($job->payload, true)['displayName'] ?? 'Unknown';
            $job->exceptionHeadline = Str::limit(explode("\n", $job->exception)[0], 80);
        }

        $latestRuns = $history->latestRuns(collect($failedJobs->items())->pluck('jobClass')->unique()->values()->all());

        return view('admin.system.failed-jobs', ['failedJobs' => $failedJobs, 'latestRuns' => $latestRuns]);
    }

    public function show(int $id, JobRunHistory $history)
    {
        $this->authorize('system');

        $failedJob = DB::table('failed_jobs')->where('id', $id)->firstOrFail();
        $payload = json_decode($failedJob->payload, true);
        $jobClass = $payload['displayName'] ?? 'Unknown';

        return view('admin.system.failed-job-show', [
            'failedJob' => $failedJob,
            'payload' => $payload,
            'jobClass' => $jobClass,
            'attempts' => $history->attemptsOf($failedJob->uuid),
            'lastRun' => $history->latestRuns([$jobClass])->get($jobClass),
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->authorize('system');

        DB::table('failed_jobs')->where('id', $id)->delete();

        return redirect()->route('admin.system.failed-jobs.index')
            ->with('success', 'Job fallido eliminado correctamente.');
    }

    public function destroyAll(): RedirectResponse
    {
        $this->authorize('system');

        DB::table('failed_jobs')->delete();

        return redirect()->route('admin.system.failed-jobs.index')
            ->with('success', 'Todos los jobs fallidos fueron eliminados.');
    }
}
