@extends('layouts.admin')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 pt-10">

  <div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center sm:justify-between">
      <div class="sm:flex-auto">
        <h1 class="text-xl font-semibold text-gray-900">Job Fallido #{{ $failedJob->id }}</h1>
        <p class="mt-2 text-sm text-gray-700">
          <a href="{{ route('admin.system.failed-jobs.index') }}" class="text-orange-600 hover:text-orange-900">&larr; Volver a la lista</a>
        </p>
      </div>
      <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
        <form method="POST" action="{{ route('admin.system.failed-jobs.destroy', $failedJob->id) }}" data-confirm="¿Eliminar este job fallido?">
          @csrf
          @method('DELETE')
          <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">
            Eliminar
          </button>
        </form>
      </div>
    </div>

    <div class="mt-8 space-y-6">
      <div class="overflow-hidden bg-white shadow sm:rounded-lg">
        <div class="border-b border-gray-200 px-4 py-5 sm:px-6">
          <h3 class="text-lg font-medium leading-6 text-gray-900">Información General</h3>
        </div>
        <div class="px-4 py-5 sm:p-6">
          <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
            <div>
              <dt class="text-sm font-medium text-gray-500">UUID</dt>
              <dd class="mt-1 text-sm text-gray-900 font-mono">{{ $failedJob->uuid }}</dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Fecha de fallo</dt>
              <dd class="mt-1 text-sm text-gray-900">{{ $failedJob->failed_at }}</dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Conexión</dt>
              <dd class="mt-1 text-sm text-gray-900">{{ $failedJob->connection }}</dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Queue</dt>
              <dd class="mt-1 text-sm text-gray-900">{{ $failedJob->queue }}</dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-sm font-medium text-gray-500">Job</dt>
              <dd class="mt-1 text-sm text-gray-900 font-mono"><a href="{{ route('admin.system.job-runs.show', ['job' => $jobClass]) }}" class="text-orange-600 hover:text-orange-900">{{ $jobClass }}</a></dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-sm font-medium text-gray-500">Última ejecución de este job</dt>
              <dd class="mt-1 text-sm text-gray-900">
                @if($lastRun)
                <x-admin.job-run-status :run="$lastRun" />
                <time title="{{ $lastRun->started_at }}">{{ $lastRun->started_at->diffForHumans() }}</time>
                · <a href="{{ route('admin.system.job-runs.show', ['job' => $jobClass]) }}" class="text-orange-600 hover:text-orange-900">ver historial</a>
                @else
                Sin ejecuciones registradas
                @endif
              </dd>
            </div>
          </dl>
        </div>
      </div>

      @if($attempts->isNotEmpty())
      <div class="overflow-hidden bg-white shadow sm:rounded-lg">
        <div class="border-b border-gray-200 px-4 py-5 sm:px-6">
          <h3 class="text-lg font-medium leading-6 text-gray-900">Intentos</h3>
        </div>
        <ul class="divide-y divide-gray-200">
          @foreach($attempts as $attempt)
          <li class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm sm:px-6">
            <span class="text-gray-500">#{{ $attempt->attempt }}</span>
            <x-admin.job-run-status :run="$attempt" />
            <time class="text-gray-900">{{ $attempt->started_at->format('d/m/Y H:i:s') }}</time>
            <span class="text-gray-500">{{ $attempt->durationLabel() }}</span>
            @if($attempt->exception)
            <span class="truncate text-red-600" title="{{ $attempt->exception }}">{{ $attempt->exceptionHeadline() }}</span>
            @endif
          </li>
          @endforeach
        </ul>
      </div>
      @endif

      <div class="overflow-hidden bg-white shadow sm:rounded-lg">
        <div class="border-b border-gray-200 px-4 py-5 sm:px-6">
          <h3 class="text-lg font-medium leading-6 text-gray-900">Excepción</h3>
        </div>
        <div class="px-4 py-5 sm:p-6">
          <pre class="overflow-x-auto text-xs text-red-700 bg-red-50 p-4 rounded-lg max-h-96 overflow-y-auto">{{ $failedJob->exception }}</pre>
        </div>
      </div>

      <div class="overflow-hidden bg-white shadow sm:rounded-lg">
        <div class="border-b border-gray-200 px-4 py-5 sm:px-6">
          <h3 class="text-lg font-medium leading-6 text-gray-900">Payload</h3>
        </div>
        <div class="px-4 py-5 sm:p-6">
          <pre class="overflow-x-auto text-xs text-gray-700 bg-gray-50 p-4 rounded-lg max-h-96 overflow-y-auto">{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
