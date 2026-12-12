@extends('layouts.admin')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 pt-10">

  <div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex-auto">
      <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Violaciones de CSP</h1>
      <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Lo que la Content-Security-Policy bloquearía si se aplicara, según reportan los navegadores de quienes visitan el sitio. Las repeticiones se agrupan; se guardan las vistas en los últimos {{ $retentionDays }} días.</p>
    </div>

    @if($directives->isNotEmpty())
    <div class="mt-6 flex flex-wrap gap-2">
      <a href="{{ route('admin.system.csp-violations.index') }}" class="dui-btn dui-btn-sm {{ $directive === '' ? 'dui-btn-primary' : 'dui-btn-ghost' }}">Todas</a>
      @foreach($directives as $name => $total)
      <a href="{{ route('admin.system.csp-violations.index', ['directive' => $name]) }}" class="dui-btn dui-btn-sm {{ $directive === $name ? 'dui-btn-primary' : 'dui-btn-ghost' }}">{{ $name }} <span class="text-xs opacity-70">{{ number_format($total, 0, ',', '.') }}</span></a>
      @endforeach
    </div>
    @endif

    @if($violations->isEmpty())
    <div class="mt-8 text-center py-12">
      <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">Sin violaciones registradas</h3>
      <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Ningún navegador reportó violaciones todavía.</p>
    </div>
    @else
    <div class="-mx-4 mt-8 overflow-x-auto shadow ring-1 ring-black ring-opacity-5 sm:-mx-6 md:mx-0 md:rounded-lg">
      <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 sm:pl-6">Directiva</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100">Bloqueado</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100">Página</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 lg:table-cell">Origen</th>
            <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-100">Veces</th>
            <th scope="col" class="hidden px-3 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-100 md:table-cell">Última vez</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
          @foreach($violations as $violation)
          <tr>
            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 dark:text-gray-100 sm:pl-6">
              {{ $violation->directive }}
              @if($violation->disposition === 'enforce')
              <span class="ml-1 text-xs text-red-600 dark:text-red-400">bloqueado</span>
              @endif
            </td>
            <td class="px-3 py-4 text-sm text-gray-700 dark:text-gray-300">
              <div class="max-w-xs break-all">{{ $violation->blocked_uri }}</div>
              @if($violation->sample)
              <code class="mt-1 block max-w-xs break-all text-xs text-gray-500 dark:text-gray-400">{{ $violation->sample }}</code>
              @endif
            </td>
            <td class="px-3 py-4 text-sm text-gray-700 dark:text-gray-300 break-all">{{ $violation->document_path }}</td>
            <td class="hidden px-3 py-4 text-sm text-gray-500 dark:text-gray-400 lg:table-cell">
              @if($violation->source_file)
              <div class="max-w-xs break-all">{{ $violation->source_file }}@if($violation->line_number):{{ $violation->line_number }}@endif</div>
              @elseif($violation->line_number)
              línea {{ $violation->line_number }}
              @else
              —
              @endif
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-right text-sm text-gray-700 dark:text-gray-300">{{ number_format($violation->hits, 0, ',', '.') }}</td>
            <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-gray-500 dark:text-gray-400 md:table-cell">
              <time title="{{ $violation->last_seen_at }}">{{ $violation->last_seen_at->diffForHumans() }}</time>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="mt-6">
      {{ $violations->links() }}
    </div>
    @endif
  </div>
</div>
@endsection
