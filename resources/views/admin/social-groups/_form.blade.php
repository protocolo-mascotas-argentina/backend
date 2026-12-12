<div class="dui-card border border-base-300 bg-base-100 p-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

        <div class="dui-form-control sm:col-span-2">
            <label class="dui-label" for="name"><span class="dui-label-text">Nombre del grupo</span></label>
            <input id="name" type="text" name="name" required maxlength="255"
                value="{{ old('name', $group?->name) }}"
                class="dui-input dui-input-bordered w-full">
        </div>

        <div class="dui-form-control sm:col-span-2">
            <label class="dui-label" for="url"><span class="dui-label-text">URL</span></label>
            <input id="url" type="url" name="url" required maxlength="1024"
                placeholder="https://www.facebook.com/groups/..."
                value="{{ old('url', $group?->url) }}"
                class="dui-input dui-input-bordered w-full">
            <span class="dui-label-text-alt mt-1 text-base-content/60">Se normaliza para evitar duplicados.</span>
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="platform"><span class="dui-label-text">Plataforma</span></label>
            <select id="platform" name="platform" class="dui-select dui-select-bordered w-full bg-base-100 leading-none">
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->value }}" @selected(old('platform', $group?->platform?->value ?? \App\Utils\Enums\SocialPlatform::FACEBOOK->value) === $platform->value)>
                        {{ $platform->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="species"><span class="dui-label-text">Especie que atiende</span></label>
            <select id="species" name="species" class="dui-select dui-select-bordered w-full bg-base-100 leading-none">
                @foreach ($speciesOptions as $species)
                    <option value="{{ $species->value }}" @selected(old('species', $group?->species?->value ?? \App\Utils\Enums\Species::ANY->value) === $species->value)>
                        {{ $species === \App\Utils\Enums\Species::DOG ? 'Perros' : ($species === \App\Utils\Enums\Species::CAT ? 'Gatos' : 'Ambas') }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="rating"><span class="dui-label-text">Calificación (1 a 5)</span></label>
            <select id="rating" name="rating" class="dui-select dui-select-bordered w-full bg-base-100 leading-none">
                <option value="">Sin calificar</option>
                @for ($star = 1; $star <= 5; $star++)
                    <option value="{{ $star }}" @selected((string) old('rating', $group?->rating) === (string) $star)>
                        {{ str_repeat('★', $star) }} ({{ $star }})
                    </option>
                @endfor
            </select>
            <span class="dui-label-text-alt mt-1 text-base-content/60">Criterio del moderador: actividad, moderación y utilidad real.</span>
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="members_count"><span class="dui-label-text">Integrantes (aprox.)</span></label>
            <input id="members_count" type="number" min="0" name="members_count"
                value="{{ old('members_count', $group?->members_count) }}"
                class="dui-input dui-input-bordered w-full">
        </div>

        <div class="dui-form-control sm:col-span-2">
            <label class="dui-label" for="area_label"><span class="dui-label-text">Zona de cobertura</span></label>
            <input id="area_label" type="text" name="area_label" maxlength="255"
                placeholder="Rosario, Santa Fe"
                value="{{ old('area_label', $group?->area_label) }}"
                class="dui-input dui-input-bordered w-full">
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="center_lat"><span class="dui-label-text">Latitud del centro</span></label>
            <input id="center_lat" type="number" step="any" name="center_lat"
                value="{{ old('center_lat', $group?->center_lat) }}"
                class="dui-input dui-input-bordered w-full">
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="center_lng"><span class="dui-label-text">Longitud del centro</span></label>
            <input id="center_lng" type="number" step="any" name="center_lng"
                value="{{ old('center_lng', $group?->center_lng) }}"
                class="dui-input dui-input-bordered w-full">
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="radius_km"><span class="dui-label-text">Radio de cobertura (km)</span></label>
            <input id="radius_km" type="number" min="1" max="500" name="radius_km" required
                value="{{ old('radius_km', $group?->radius_km ?? config('biz.social_groups.default_radius_km')) }}"
                class="dui-input dui-input-bordered w-full">
            <span class="dui-label-text-alt mt-1 text-base-content/60">Sin coordenadas el grupo no se recomienda en las fichas.</span>
        </div>

        <div class="dui-form-control">
            <label class="dui-label" for="status"><span class="dui-label-text">Estado</span></label>
            <select id="status" name="status" class="dui-select dui-select-bordered w-full bg-base-100 leading-none">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $group?->status?->value ?? \App\Utils\Enums\SocialGroupStatus::ACTIVE->value) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="dui-form-control sm:col-span-2">
            <label class="dui-label" for="description"><span class="dui-label-text">Descripción</span></label>
            <textarea id="description" name="description" rows="3" maxlength="2000"
                class="dui-textarea dui-textarea-bordered w-full">{{ old('description', $group?->description) }}</textarea>
        </div>

        <div class="dui-form-control sm:col-span-2">
            <label class="dui-label" for="notes"><span class="dui-label-text">Notas internas</span></label>
            <textarea id="notes" name="notes" rows="2" maxlength="2000"
                class="dui-textarea dui-textarea-bordered w-full">{{ old('notes', $group?->notes) }}</textarea>
        </div>
    </div>

    <div class="mt-6 flex items-center gap-3">
        <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">{{ $submitLabel }}</button>
        <a href="{{ route('admin.social-groups.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
    </div>
</div>
