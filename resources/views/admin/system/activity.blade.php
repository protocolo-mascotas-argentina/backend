@extends('layouts.admin')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 pt-10">

  <div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
      <div class="sm:flex-auto">
        <h1 class="text-xl font-semibold text-gray-900">Actividad del Sistema</h1>
        <p class="mt-2 text-sm text-gray-700">La lista de eventos recientes ocurridos en el sistema.</p>
      </div>
    </div>
    <div class="-mx-4 mt-8 overflow-hidden shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg">
      <table class="min-w-full divide-y divide-gray-300">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Momento</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 lg:table-cell">Usuario</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 sm:table-cell">Evento</th>
            <th scope="col" class="hidden sm:block px-3 py-3.5 text-left text-sm font-semibold text-gray-900 sm:table-cell">Sujeto</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 bg-white">
          @foreach($activities as $activity)

            @switch($activity->getProperty('type'))
                @case('warn')
                    <tr class="bg-yellow-50">
                @break;
                @case('alert')
                    <tr class="bg-yellow-100">
                @break;
                @case('error')
                    <tr class="bg-red-50">
                @break;
                @case('danger')
                    <tr class="bg-red-100">
                @break;
                @case('sys')
                    <tr class="bg-indigo-50">
                @break;
            @endswitch

            <td class="w-auto max-w-0 py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:w-48 sm:max-w-none sm:pl-6">
              @if($absolute_timestamps ?? false)
              <time class="text-gray-400" title="{{ $activity->created_at->diffForHumans() }}">{{ $activity->created_at }}</time>
              @else
              <time class="text-gray-400" title="{{ $activity->created_at }}">{{ $activity->created_at->diffForHumans() }}</time>
              @endif
              <dl class="font-normal lg:hidden">
                <dt class="sr-only">Hora</dt>
                <dd class="mt-1 truncate text-gray-700 font-bold">
                  @switch($activity->getProperty('type'))
                  @case('sys')
                    System
                  @break;
                  @default
                    {{ optional($activity->causer)->name ?? 'Guest' }}&nbsp;&nbsp;<span class="text-gray-400">{{ optional($activity->causer)->getRolesString() }}</span>
                  @endswitch
                  </dd>
                <dt class="sr-only sm:hidden">Evento</dt>
                <dd class="mt-2 text-gray-900 text-md sm:hidden">
                  {{ $activity->description }}
                  @include('admin.system._activity-changes', ['changes' => $activity->getProperty('changes')])
                </dd>
                <dt class="sr-only sm:hidden">Sujeto</dt>
                <dd class="mt-2 text-gray-900 text-md sm:hidden">
                  <pre>{{ $activity->subject ?? '' }}</pre>
                </dd>
              </dl>
            </td>
            <td class="w-auto sm:w-64 hidden px-3 py-4 text-sm text-gray-700 lg:table-cell font-bold">
                @switch($activity->getProperty('type'))
                @case('sys')
                  System
                @break;
                @default
                  {{ optional($activity->causer)->name ?? 'Invitado' }}&nbsp;&nbsp;<span class="text-gray-400">{{ optional($activity->causer)->getRolesString() }}</span>
                @endswitch
            </td>
            <td class="hidden px-3 py-4 text-sm text-gray-500 sm:table-cell">
              {{ $activity->description }}
              @include('admin.system._activity-changes', ['changes' => $activity->getProperty('changes')])
            </td>
            <td class="hidden sm:block px-3 py-4 text-sm text-gray-500">
              <pre>{{ $activity->subject ?? '' }}</pre>
            </td>
          </tr>
          @endforeach

        </tbody>
      </table>
    </div>

  <div class="py-6">
  {{ $activities->links() }}
  </div>

  </div>


</div>
@endsection
