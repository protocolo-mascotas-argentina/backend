<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetInstructionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'pet_instruction_set_id',
        'icon',
        'title',
        'body',
        'position',
        'enabled',
    ];

    /**
     * The SVG icons a card may carry, keyed by their `x-dashboard.icon` name.
     *
     * @var array<string, string>
     */
    public const ICONS = [
        'paw' => 'Huella',
        'clock' => 'Reloj',
        'calendar' => 'Calendario',
        'hashtag' => 'Numeral',
        'camera' => 'Cámara',
        'users' => 'Personas',
        'mail' => 'Email',
        'shield' => 'Escudo',
        'chat' => 'Mensaje',
        'heart' => 'Corazón',
        'search' => 'Lupa',
        'map' => 'Mapa',
        'warning' => 'Advertencia',
        'check' => 'Tilde',
    ];

    /**
     * Cards saved before icons were SVG still hold an emoji; those fall back
     * to the paw so no emoji ever reaches the page.
     */
    public function iconName(): string
    {
        return array_key_exists((string) $this->icon, self::ICONS) ? $this->icon : 'paw';
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    public function set(): BelongsTo
    {
        return $this->belongsTo(PetInstructionSet::class, 'pet_instruction_set_id');
    }
}
