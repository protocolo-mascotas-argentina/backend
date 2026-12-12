@extends('layouts.admin')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 pt-10">

  <div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center sm:justify-between">
      <div class="sm:flex-auto">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Ejecuciones de jobs</h1>
        <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Última ejecución, último éxito y último fallo de cada job en cola. Se guardan los últimos {{ $retentionDays }} días.</p>
      </div>
      <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
        <a href="{{ route('admin.system.failed-jobs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Jobs fallidos</a>
      </div>
    </div>

    @if($jobs->isEmpty())
    <div class="mt-8 text-center py-12">
      <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Sin ejecuciones registradas</h3>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Todavía no corrió ningún job desde que se activó el registro.</p>
    </div>
    @else
    <div class="-mx-4 mt-8 overflow-x-auto shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg">
      <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 sm:pl-6">Job</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100">Última ejecución</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 md:table-cell">Último éxito</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 md:table-cell">Último fallo</th>
            <th scope="col" class="hidden px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100 lg:table-cell">24 h</th>
            <th scope="col" class="hidden px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100 lg:table-cell">7 días</th>
            <th scope="col" class="hidden px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100 xl:table-cell">Duración media</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
          @foreach($jobs as $row)
          <tr>
            <td class="py-4 pl-4 pr-3 text-sm sm:pl-6">
              <a href="{{ route('admin.system.job-runs.show', ['job' => $row['job']]) }}" class="font-medium text-orange-600 hover:text-orange-900 dark:text-orange-400" title="{{ $row['job'] }}">{{ $row['shortJob'] }}</a>
              <div class="text-xs text-gray-500 dark:text-gray-400">{{ $row['lastRun']->queue }}</div>
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-700 dark:text-gray-300">
              <x-admin.job-run-status :run="$row['lastRun']" />
              <time class="ml-1" title="{{ $row['lastRun']->started_at }}">{{ $row['lastRun']->started_at->diffForHumans() }}</time>
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-gray-500 dark:text-gray-400 md:table-cell">
              @if($row['lastSucceededAt'])
              <time title="{{ $row['lastSucceededAt'] }}">{{ $row['lastSucceededAt']->diffForHumans() }}</time>
              @else
              —
              @endif
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-sm md:table-cell {{ $row['lastFailedAt'] ? 'text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400' }}">
              @if($row['lastFailedAt'])
              <time title="{{ $row['lastFailedAt'] }}">{{ $row['lastFailedAt']->diffForHumans() }}</time>
              @else
              —
              @endif
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-right text-sm text-gray-700 dark:text-gray-300 lg:table-cell">
              {{ $row['runs24h'] }}
              @if($row['failed24h'] > 0)
              <span class="text-red-600 dark:text-red-400">({{ $row['failed24h'] }} ✗)</span>
              @endif
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-right text-sm text-gray-700 dark:text-gray-300 lg:table-cell">
              {{ $row['runs7d'] }}
              @if($row['failed7d'] > 0)
              <span class="text-red-600 dark:text-red-400">({{ $row['failed7d'] }} ✗)</span>
              @endif
            </td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-right text-sm text-gray-500 dark:text-gray-400 xl:table-cell">
              {{ $row['avgDuration7d'] }}
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

  </div>

</div>
@endsection
