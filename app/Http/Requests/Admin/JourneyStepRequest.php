<?php

namespace App\Http\Requests\Admin;

use App\Enums\DashboardPersona;
use App\Enums\JourneyPhase;
use App\Services\Journey\Handlers\WatchVideoStep;
use App\Utils\Enums\Species;
use App\Utils\YouTube\YouTubeVideo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JourneyStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'persona' => ['required', Rule::in([DashboardPersona::Family->value, DashboardPersona::Transit->value])],
            'species' => ['required', Rule::in(array_column(Species::cases(), 'value'))],
            'phase' => ['required', Rule::in(array_column(JourneyPhase::cases(), 'value'))],
            'day_offset' => ['required', 'integer', 'min:0', 'max:365'],
            'position' => ['required', 'integer', 'min:0', 'max:999'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'action_key' => ['nullable', 'string', Rule::in(array_keys((array) config('journey.handlers', [])))],
            'video' => [
                Rule::requiredIf(fn (): bool => $this->input('action_key') === 'watch_video'),
                'nullable',
                'string',
                'max:255',
                fn (string $attribute, mixed $value, callable $fail) => YouTubeVideo::tryFrom((string) $value) === null
                    ? $fail('Pegá el enlace de un video de YouTube. Aceptamos el link para compartir, el de la barra del navegador o el de un Short.')
                    : null,
            ],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'persona.in' => 'Solo las familias y los tránsitos tienen recorrido.',
            'day_offset.max' => 'El paso no puede programarse más allá del año del caso.',
            'action_key.in' => 'Esa acción no tiene un manejador registrado en config/journey.php.',
            'video.required' => 'Un paso de video necesita el enlace del video que la familia tiene que mirar.',
            'body.max' => 'El texto del paso tiene que entrar en un correo: usá hasta 2000 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'action_key' => $this->input('action_key') ?: null,
            'cta_label' => $this->input('cta_label') ?: null,
            'video' => $this->input('action_key') === 'watch_video' ? $this->input('video') : null,
        ]);
    }

    /**
     * The video field is stored inside the step's handler configuration rather
     * than as a column of its own, so one JSON payload can serve whatever the
     * next step type needs.
     *
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated();

        $video = $validated['video'] ?? null;
        unset($validated['video']);

        $validated['action_config'] = $video === null
            ? null
            : [WatchVideoStep::CONFIG_KEY => (string) YouTubeVideo::tryFrom((string) $video)];

        return $validated;
    }
}
