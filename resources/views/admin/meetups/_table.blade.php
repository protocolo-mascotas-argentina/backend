<section>
    <h2 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">{{ $title }} <span class="text-sm font-normal text-gray-500">({{ $meetups->count() }})</span></h2>

    @if ($meetups->isEmpty())
        <p class="rounded-lg bg-white p-4 text-sm text-gray-500 shadow dark:bg-gray-800 dark:text-gray-400">{{ $empty }}</p>
    @else
        <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3">Charla</th>
                        <th class="px-4 py-3">Cuándo</th>
                        <th class="px-4 py-3">Modalidad</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Anotados</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700 dark:divide-gray-700 dark:text-gray-300">
                    @foreach ($meetups as $meetup)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('meetups.show', $meetup) }}" target="_blank" class="font-medium text-gray-900 hover:underline dark:text-white">{{ $meetup->title }}</a>
                                @if ($meetup->placeLabel())
                                    <div class="text-xs text-gray-500">{{ $meetup->placeLabel() }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $meetup->scheduleLabel() }}</td>
                            <td class="px-4 py-3">{{ $meetup->modality->emoji() }} {{ $meetup->modality->label() }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'dui-badge dui-badge-sm',
                                    'dui-badge-ghost' => $meetup->isDraft(),
                                    'dui-badge-success' => $meetup->isPublished(),
                                    'dui-badge-error' => $meetup->isCancelled(),
                                ])>{{ $meetup->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.meetups.attendees', $meetup) }}" class="hover:underline">
                                    {{ $meetup->attendees_count }}@if ($meetup->capacity) / {{ $meetup->capacity }}@endif
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <a href="{{ route('admin.meetups.edit', $meetup) }}" class="dui-btn dui-btn-xs">Editar</a>
                                    <a href="{{ route('admin.meetups.create', ['duplicar' => $meetup->slug]) }}" class="dui-btn dui-btn-xs">Duplicar</a>
                                    <a href="{{ route('admin.meetups.attendees', $meetup) }}" class="dui-btn dui-btn-xs">Anotados</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
