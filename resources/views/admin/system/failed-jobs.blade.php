@extends('layouts.admin')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 pt-10">

  <div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center sm:justify-between">
      <div class="sm:flex-auto">
        <h1 class="text-xl font-semibold text-gray-900">Jobs Fallidos</h1>
        <p class="mt-2 text-sm text-gray-700">Lista de jobs que fallaron durante su ejecución. Total: {{ $failedJobs->count() }}</p>
      </div>
      <div class="mt-4 flex gap-2 sm:mt-0 sm:ml-16 sm:flex-none">
        <a href="{{ route('admin.system.job-runs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Ejecuciones</a>
      @if($failedJobs->count() > 0)
        <form method="POST" action="{{ route('admin.system.failed-jobs.destroy-all') }}" data-confirm="¿Estás seguro de eliminar TODOS los jobs fallidos?">
          @csrf
          @method('DELETE')
          <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">
            Limpiar todos
          </button>
        </form>
      @endif
      </div>
    </div>

    @if(session('success'))
    <div class="mt-4 rounded-md bg-green-50 p-4">
      <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
    </div>
    @endif

    @if($failedJobs->count() === 0)
    <div class="mt-8 text-center py-12">
      <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
      </svg>
      <h3 class="mt-2 text-sm font-medium text-gray-900">Sin jobs fallidos</h3>
      <p class="mt-1 text-sm text-gray-500">No hay jobs fallidos en este momento.</p>
    </div>
    @else
    <div class="-mx-4 mt-8 overflow-hidden shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg">
      <table class="min-w-full divide-y divide-gray-300">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">ID</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 sm:table-cell">Queue</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Job</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 lg:table-cell">Error</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Fecha</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 md:table-cell">Última ejecución</th>
            <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-6">
              <span class="sr-only">Acciones</span>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 bg-white">
          @foreach($failedJobs as $job)
          <tr>
            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">
              {{ $job->id }}
              <dl class="font-normal sm:hidden">
                <dt class="sr-only">Queue</dt>
                <dd class="mt-1 text-gray-500">{{ $job->queue }}</dd>
              </dl>
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-gray-500 sm:table-cell">{{ $job->queue }}</td>
            <td class="px-3 py-4 text-sm text-gray-900">
              <a href="{{ route('admin.system.failed-jobs.show', $job->id) }}" class="text-orange-600 hover:text-orange-900 font-medium">
                {{ class_basename($job->jobClass) }}
              </a>
            </td>
            <td class="hidden px-3 py-4 text-sm text-red-600 lg:table-cell">
              <span class="truncate block max-w-md" title="{{ $job->exceptionHeadline }}">{{ $job->exceptionHeadline }}</span>
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
              <time title="{{ $job->failed_at }}">{{ \Carbon\Carbon::parse($job->failed_at)->diffForHumans() }}</time>
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-gray-500 md:table-cell">
              @if($latestRuns->has($job->jobClass))
              <a href="{{ route('admin.system.job-runs.show', ['job' => $job->jobClass]) }}" class="hover:text-orange-700">
                <x-admin.job-run-status :run="$latestRuns->get($job->jobClass)" />
                <time title="{{ $latestRuns->get($job->jobClass)->started_at }}">{{ $latestRuns->get($job->jobClass)->started_at->diffForHumans() }}</time>
              </a>
              @else
              —
              @endif
            </td>
            <td class="whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
              <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.system.failed-jobs.show', $job->id) }}" class="text-orange-600 hover:text-orange-900">Ver</a>
                <form method="POST" action="{{ route('admin.system.failed-jobs.destroy', $job->id) }}" data-confirm="¿Eliminar este job fallido?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="text-red-600 hover:text-red-900">Eliminar</button>
                </form>
              </div>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="py-6">
      {{ $failedJobs->links() }}
    </div>
    @endif

  </div>

</div>
@endsection
