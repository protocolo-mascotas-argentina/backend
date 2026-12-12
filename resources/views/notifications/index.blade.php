@extends('layouts.landing')

@section('title', 'Avisos')

@section('content')

    @include('landing.header')

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-base-content">Avisos</h1>
                    <p class="text-sm text-base-content/70">
                        @if ($unreadCount > 0)
                            Tenés {{ $unreadCount }} {{ Str::plural('aviso', $unreadCount) }} sin leer.
                        @else
                            Estás al día.
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    @if ($unreadCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="dui-btn dui-btn-sm">Marcar todo leído</button>
                        </form>
                    @endif

                    <a href="{{ route('profile.edit') }}#notifications" class="dui-btn dui-btn-ghost dui-btn-sm">
                        Configurar
                    </a>
                </div>
            </div>

            @include('admin._flash')

            <ul class="divide-y divide-base-300 overflow-hidden rounded-box border border-base-300 bg-base-100">
                @forelse ($items as $item)
                    <li class="{{ $item->isRead ? '' : 'bg-orange-50/60 dark:bg-orange-950/20' }}">
                        <a href="{{ $item->url ? route('notifications.open', ['notification' => $item->id]) : route('notifications.index') }}"
                           class="flex gap-3 px-4 py-4 transition hover:bg-base-200">
                            <span class="text-xl leading-none">{{ $item->type->icon() }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-base-content">{{ $item->title }}</span>
                                @if ($item->body)
                                    <span class="block text-sm text-base-content/70">{{ $item->body }}</span>
                                @endif
                                <span class="mt-1 block text-xs text-base-content/50">
                                    {{ $item->createdAt->diffForHumans() }}
                                    @if ($item->isGeneral)
                                        · Aviso general
                                    @endif
                                </span>
                            </span>
                            @unless ($item->isRead)
                                <span class="mt-2 h-2 w-2 flex-shrink-0 rounded-full bg-red-500"></span>
                            @endunless
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-12 text-center text-sm text-base-content/60">
                        Todavía no tenés avisos.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

@endsection
