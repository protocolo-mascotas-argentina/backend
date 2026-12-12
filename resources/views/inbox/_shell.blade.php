@extends('layouts.landing')

@section('title', 'Mensajes')

@section('content')

    @include('landing.header')

    <div class="py-6 sm:py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-base-content">Mensajes</h1>
                    <p class="text-sm text-base-content/70">Hablá con otras personas sin mostrar tus datos de contacto.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="dui-join">
                        <a href="{{ route('inbox.index') }}"
                           @class(['dui-btn dui-btn-sm dui-join-item', 'dui-btn-active' => ! $showingArchived])>Bandeja</a>
                        <a href="{{ route('inbox.index', ['archivadas' => 1]) }}"
                           @class(['dui-btn dui-btn-sm dui-join-item', 'dui-btn-active' => $showingArchived])>Archivadas</a>
                    </div>
                    <a href="{{ route('inbox.team') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Escribile al equipo</a>
                </div>
            </div>

            <div class="mb-4 flex flex-col gap-2">
                @include('admin._flash')
            </div>

            <div class="grid min-h-[32rem] overflow-hidden rounded-box border border-base-300 bg-base-100 lg:grid-cols-[22rem_1fr]">
                <aside @class(['border-base-300 lg:border-r', 'hidden lg:block' => $active !== null])>
                    @include('inbox._thread-list')
                </aside>

                <section @class(['flex min-w-0 flex-col', 'hidden lg:flex' => $active === null])>
                    @yield('thread')
                </section>
            </div>
        </div>
    </div>
@endsection
