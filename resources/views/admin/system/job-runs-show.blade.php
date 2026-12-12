@extends('layouts.admin')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 pt-10">

  <div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center sm:justify-between">
      <div class="sm:flex-auto">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $shortJob }}</h1>
        <p class="mt-1 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $job }}</p>
        <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
          <a href="{{ route('admin.system.job-runs.index') }}" class="text-orange-600 hover:text-orange-900 dark:text-orange-400">&larr; Todas las ejecuciones</a>
          @if($lastRun)
          · Última ejecución <x-admin.job-run-status :run="$lastRun" /> <time title="{{ $lastRun->started_at }}">{{ $lastRun->started_at->diffForHumans() }}</time>
          @endif
        </p>
      </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
      <a href="{{ route('admin.system.job-runs.show', ['job' => $job]) }}" @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => $status === null, 'dui-btn-ghost' => $status !== null])>Todas</a>
      @foreach($statuses as $option)
      <a href="{{ route('admin.system.job-runs.show', ['job' => $job, 'status' => $option->value]) }}" @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => $status === $option, 'dui-btn-ghost' => $status !== $option])>{{ $option->label() }}</a>
      @endforeach
    </div>

    @if($runs->isEmpty())
    <div class="mt-8 text-center py-12">
      <p class="text-sm text-gray-500 dark:text-gray-400">No hay ejecuciones registradas con este filtro.</p>
    </div>
    @else
    <div class="-mx-4 mt-6 overflow-x-auto shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg">
      <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 sm:pl-6">Inicio</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100">Estado</th>
            <th scope="col" class="hidden px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100 sm:table-cell">Intento</th>
            <th scope="col" class="hidden px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100 sm:table-cell">Duración</th>
            <th scope="col" class="hidden px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100 lg:table-cell">Memoria</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 md:table-cell">Queue</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100">Error</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
          @foreach($runs as $run)
          <tr>
            <td class="whitespace-nowrap py-3 pl-4 pr-3 text-sm text-gray-900 dark:text-gray-100 sm:pl-6">
              <time title="{{ $run->started_at->diffForHumans() }}">{{ $run->started_at->format('d/m/Y H:i:s') }}</time>
            </td>
            <td class="whitespace-nowrap px-3 py-3 text-sm"><x-admin.job-run-status :run="$run" /></td>
            <td class="hidden whitespace-nowrap px-3 py-3 text-right text-sm text-gray-500 dark:text-gray-400 sm:table-cell">{{ $run->attempt }}</td>
            <td class="hidden whitespace-nowrap px-3 py-3 text-right text-sm text-gray-500 dark:text-gray-400 sm:table-cell">{{ $run->durationLabel() }}</td>
            <td class="hidden whitespace-nowrap px-3 py-3 text-right text-sm text-gray-500 dark:text-gray-400 lg:table-cell">{{ $run->peak_memory_mb === null ? '—' : $run->peak_memory_mb.' MB' }}</td>
            <td class="hidden whitespace-nowrap px-3 py-3 text-sm text-gray-500 dark:text-gray-400 md:table-cell">{{ $run->connection }} / {{ $run->queue }}</td>
            <td class="px-3 py-3 text-sm text-red-600 dark:text-red-400">
              @if($run->exception)
              <span class="block max-w-md truncate" title="{{ $run->exception }}">{{ $run->exceptionHeadline() }}</span>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="py-6">
      {{ $runs->links() }}
    </div>
    @endif

  </div>

</div>
@endsection
