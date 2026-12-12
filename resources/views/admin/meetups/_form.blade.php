@csrf

<div x-data="{ modality: @js(old('modality', $meetup->modality?->value ?? 'virtual')) }" class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Título</label>
        <input type="text" name="title" id="title" required maxlength="160"
               value="{{ old('title', $meetup->title) }}"
               placeholder="Cómo publicar y difundir un caso"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('title')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="summary" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Resumen corto</label>
        <input type="text" name="summary" id="summary" required maxlength="280"
               value="{{ old('summary', $meetup->summary) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        <p class="mt-1 text-xs text-gray-500">Se ve en la tarjeta de la charla, sólo para usuarios registrados.</p>
        @error('summary')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Descripción (Markdown)</label>
        <textarea name="description" id="description" rows="8" maxlength="10000"
                  class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 font-mono shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">{{ old('description', $meetup->description) }}</textarea>
        @error('description')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha</label>
        <input type="date" name="date" id="date" required
               value="{{ old('date', $meetup->starts_at?->format('Y-m-d')) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('date')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="time" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Hora de inicio</label>
            <input type="time" name="time" id="time" required
                   value="{{ old('time', $meetup->starts_at?->format('H:i')) }}"
                   class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            @error('time')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
        </div>
        <div>
            <label for="duration_minutes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Duración (min)</label>
            <input type="number" name="duration_minutes" id="duration_minutes" required min="15" max="600" step="5" list="meetup-durations"
                   value="{{ old('duration_minutes', $meetup->duration_minutes) }}"
                   class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            <datalist id="meetup-durations">
                @foreach ($durations as $duration)
                    <option value="{{ $duration }}"></option>
                @endforeach
            </datalist>
            @error('duration_minutes')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
        </div>
    </div>
    <p class="-mt-4 text-xs text-gray-500 md:col-span-2">Horario de Argentina.</p>

    <div class="md:col-span-2">
        <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Modalidad</span>
        <div class="mt-2 flex flex-wrap gap-4">
            @foreach ($modalities as $modality)
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="radio" name="modality" value="{{ $modality->value }}" x-model="modality" class="dui-radio dui-radio-sm">
                    {{ $modality->emoji() }} {{ $modality->label() }}
                </label>
            @endforeach
        </div>
        @error('modality')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <template x-if="modality !== 'virtual'">
        <div class="grid grid-cols-1 gap-6 md:col-span-2 md:grid-cols-2">
            <div>
                <label for="venue_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Lugar (opcional)</label>
                <input type="text" name="venue_name" id="venue_name" maxlength="160"
                       value="{{ old('venue_name', $meetup->venue_name) }}"
                       placeholder="Centro cultural, veterinaria, plaza…"
                       class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                @error('venue_name')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Dirección</label>
                <input type="text" name="address" id="address" maxlength="255"
                       value="{{ old('address', $meetup->address) }}"
                       class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                @error('address')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ciudad</label>
                <input type="text" name="city" id="city" maxlength="120"
                       value="{{ old('city', $meetup->city) }}"
                       class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                @error('city')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="province" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Provincia</label>
                <select name="province" id="province"
                        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                    <option value="">Elegí una provincia</option>
                    @foreach ($provinces as $province)
                        <option value="{{ $province }}" @selected(old('province', $meetup->province) === $province)>{{ $province }}</option>
                    @endforeach
                </select>
                @error('province')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
            </div>
            <div class="md:col-span-2">
                <label for="maps_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Link de Google Maps (opcional)</label>
                <input type="url" name="maps_url" id="maps_url" maxlength="2048"
                       value="{{ old('maps_url', $meetup->maps_url) }}"
                       placeholder="https://maps.app.goo.gl/…"
                       class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                @error('maps_url')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
            </div>
        </div>
    </template>

    <template x-if="modality !== 'in_person'">
        <div class="md:col-span-2">
            <label for="virtual_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Link de la llamada (opcional)</label>
            <input type="url" name="virtual_url" id="virtual_url" maxlength="2048"
                   value="{{ old('virtual_url', $meetup->virtual_url) }}"
                   placeholder="https://meet.google.com/…"
                   class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            <p class="mt-1 text-xs text-gray-500">Sólo lo ven las personas anotadas. Si lo dejás vacío, avisamos que se comparte en el grupo de WhatsApp.</p>
            @error('virtual_url')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
        </div>
    </template>

    <div class="md:col-span-2">
        <label for="whatsapp_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Link del grupo de WhatsApp</label>
        <input type="url" name="whatsapp_url" id="whatsapp_url" required maxlength="2048"
               value="{{ old('whatsapp_url', $meetup->whatsapp_url) }}"
               placeholder="https://chat.whatsapp.com/…"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        <p class="mt-1 text-xs text-gray-500">Sólo lo ven las personas anotadas.</p>
        @error('whatsapp_url')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="host_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">A cargo de (opcional)</label>
        <input type="text" name="host_name" id="host_name" maxlength="120"
               value="{{ old('host_name', $meetup->host_name) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('host_name')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="capacity" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cupo (opcional)</label>
        <input type="number" name="capacity" id="capacity" min="1"
               value="{{ old('capacity', $meetup->capacity) }}"
               placeholder="Sin límite"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('capacity')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="md:col-span-2">
        <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">¿Para quién es?</span>
        <div class="mt-2 flex flex-wrap gap-4">
            @foreach ($audiences as $audience)
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="audiences[]" value="{{ $audience->value }}" class="dui-checkbox dui-checkbox-sm"
                           @checked(in_array($audience->value, old('audiences', $meetup->audienceValues()), true))>
                    {{ $audience->label() }}
                </label>
            @endforeach
        </div>
        @error('audiences')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="cover" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Imagen de portada (opcional)</label>
        @if ($meetup->exists && $meetup->coverUrl())
            <div class="mt-2 flex items-center gap-4">
                <img src="{{ $meetup->coverUrl() }}" alt="" class="h-20 rounded-md object-cover">
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="remove_cover" value="1" class="dui-checkbox dui-checkbox-sm">
                    Quitar imagen
                </label>
            </div>
        @endif
        <input type="file" name="cover" id="cover" accept="image/jpeg,image/png,image/webp"
               class="dui-file-input dui-file-input-bordered dui-file-input-sm mt-2 w-full">
        <p class="mt-1 text-xs text-gray-500">Es pública: se ve en la tarjeta y al compartir el link. Ideal 1200×630.</p>
        @error('cover')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    @unless ($meetup->isCancelled())
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Estado</label>
            <select name="status" id="status" required
                    class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $meetup->status?->value ?? 'draft') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            @error('status')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
        </div>
    @else
        <input type="hidden" name="status" value="published">
    @endunless
</div>

<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('admin.meetups.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Volver</a>
    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
</div>
