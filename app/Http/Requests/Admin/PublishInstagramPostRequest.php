<?php

namespace App\Http\Requests\Admin;

use App\Services\Instagram\InstagramCollaborators;
use App\Services\Instagram\InstagramPhotos;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PublishInstagramPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:30'],
            'caption' => ['required', 'string', 'max:2200'],
            'force' => ['nullable', 'boolean'],
            'instagram_handle' => ['nullable', 'string', 'max:60', 'required_if_accepted:tag_on_photo', 'required_if_accepted:invite_collaborator'],
            'tag_on_photo' => ['nullable', 'boolean'],
            'invite_collaborator' => ['nullable', 'boolean'],
            'photos' => ['sometimes', 'array', 'min:1', 'max:'.InstagramPhotos::MAX_PHOTOS],
            'photos.*' => ['required', 'string', 'max:40', 'distinct'],
            'gatherings' => ['sometimes', 'array', 'max:'.InstagramCollaborators::MAX_GATHERINGS],
            'gatherings.*' => ['required', 'integer', 'distinct'],
            'schedule' => ['nullable', 'boolean'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
            'gatherings_auto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The photos kept on the preview, in order, or null when the form sent no
     * choice (every photo goes).
     *
     * @return list<string>|null
     */
    public function photoKeys(): ?array
    {
        return $this->has('photos') ? array_values(array_map('strval', (array) $this->validated('photos'))) : null;
    }

    /**
     * Gatherings kept as collaborators on the preview.
     *
     * @return list<int>
     */
    public function gatheringIds(): array
    {
        return array_values(array_map('intval', (array) $this->validated('gatherings', [])));
    }

    /**
     * Gatherings for a scheduled post: null leaves the pick to when it goes out.
     *
     * @return list<int>|null
     */
    public function scheduledGatheringIds(): ?array
    {
        return $this->boolean('gatherings_auto') ? null : $this->gatheringIds();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reference' => 'referencia',
            'caption' => 'texto de la publicación',
            'force' => 'forzar',
            'instagram_handle' => 'cuenta de Instagram del contacto',
            'photos' => 'fotos',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'caption.max' => 'Instagram acepta hasta 2200 caracteres en el texto.',
            'instagram_handle.required_if_accepted' => 'Indicá la cuenta de Instagram para etiquetarla o invitarla.',
            'photos.min' => 'Dejá al menos una foto para publicar.',
            'gatherings.max' => 'Se pueden invitar hasta '.InstagramCollaborators::MAX_GATHERINGS.' agrupaciones por publicación.',
            'scheduled_at.after' => 'Elegí un horario que todavía no pasó.',
            'photos.max' => 'Instagram acepta hasta '.InstagramPhotos::MAX_PHOTOS.' fotos por publicación.',
        ];
    }
}
