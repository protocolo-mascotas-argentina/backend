<?php

namespace App\Http\Requests\Admin;

use App\Models\Meetup;
use App\Utils\Enums\MeetupAudience;
use App\Utils\Enums\MeetupModality;
use App\Utils\Enums\MeetupStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StoreMeetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Meetup::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $needsVenue = Rule::requiredIf(fn (): bool => MeetupModality::tryFrom((string) $this->input('modality'))?->hasVenue() ?? false);

        return [
            'title' => ['required', 'string', 'min:4', 'max:160'],
            'summary' => ['required', 'string', 'max:280'],
            'description' => ['nullable', 'string', 'max:10000'],
            'host_name' => ['nullable', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'modality' => ['required', Rule::in(MeetupModality::values())],
            'venue_name' => ['nullable', 'string', 'max:160'],
            'address' => [$needsVenue, 'nullable', 'string', 'max:255'],
            'city' => [$needsVenue, 'nullable', 'string', 'max:120'],
            'province' => [$needsVenue, 'nullable', Rule::in(array_keys(config('biz.geo.states')))],
            'maps_url' => ['nullable', 'url:https', 'max:2048'],
            'virtual_url' => ['nullable', 'url:https', 'max:2048'],
            'whatsapp_url' => ['required', 'url:https', 'max:2048', 'regex:#^https://(chat\.whatsapp\.com|wa\.me|(www\.)?whatsapp\.com)/#i'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'audiences' => ['nullable', 'array'],
            'audiences.*' => [Rule::in(MeetupAudience::values())],
            'status' => ['required', Rule::in([MeetupStatus::Draft->value, MeetupStatus::Published->value])],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Ingresá el título de la charla.',
            'summary.required' => 'Ingresá un resumen corto.',
            'date.required' => 'Elegí la fecha.',
            'time.required' => 'Elegí el horario de inicio.',
            'duration_minutes.required' => 'Indicá la duración.',
            'duration_minutes.min' => 'La duración mínima es de 15 minutos.',
            'address.required' => 'Ingresá la dirección para una charla presencial o híbrida.',
            'city.required' => 'Ingresá la ciudad para una charla presencial o híbrida.',
            'province.required' => 'Elegí la provincia para una charla presencial o híbrida.',
            'whatsapp_url.required' => 'Ingresá el link del grupo de WhatsApp.',
            'whatsapp_url.regex' => 'El link debe ser de WhatsApp (chat.whatsapp.com o wa.me).',
            'capacity.min' => 'El cupo tiene que ser de al menos 1 persona.',
        ];
    }

    /**
     * Validated data mapped onto meetup columns.
     *
     * @return array<string, mixed>
     */
    public function meetupAttributes(): array
    {
        $data = $this->validated();
        $modality = MeetupModality::from($data['modality']);

        $attributes = collect($data)
            ->except(['date', 'time', 'cover', 'remove_cover'])
            ->put('starts_at', Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time']))
            ->put('audiences', $data['audiences'] ?? [])
            ->all();

        if (! $modality->hasVenue()) {
            $attributes = array_merge($attributes, ['venue_name' => null, 'address' => null, 'city' => null, 'province' => null, 'maps_url' => null]);
        }

        if (! $modality->isOnline()) {
            $attributes['virtual_url'] = null;
        }

        return $attributes;
    }
}
