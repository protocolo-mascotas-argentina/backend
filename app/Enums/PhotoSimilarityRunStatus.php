<?php

namespace App\Enums;

/**
 * How a photo similarity run ended. Every run leaves one of these behind, so a
 * moderator can tell "nothing to compare" apart from "the worker never ran" or
 * "the AI provider refused".
 */
enum PhotoSimilarityRunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case NoPairs = 'no_pairs';
    case NoPhotos = 'no_photos';
    case Disabled = 'disabled';
    case Ineligible = 'ineligible';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'En cola',
            self::Running => 'En curso',
            self::Completed => 'Completado',
            self::NoPairs => 'Sin pares para comparar',
            self::NoPhotos => 'Sin fotos utilizables',
            self::Disabled => 'Función deshabilitada',
            self::Ineligible => 'Sin apoyos o inactiva',
            self::Failed => 'Error',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Queued => 'Si no avanza, no hay un worker escuchando la cola de similitud de fotos.',
            self::Running => 'El worker está procesando la publicación.',
            self::Completed => 'Se calcularon pares con fotos de ambos lados.',
            self::NoPairs => 'El motor de coincidencias todavía no encontró candidatos para esta publicación.',
            self::NoPhotos => 'Ningún par tiene fotos de la mascota visibles en ambos lados.',
            self::Disabled => 'El worker ve la función apagada: revisá PHOTO_SIMILARITY_ENABLED y reiniciá los workers.',
            self::Ineligible => 'La publicación no está activa o no tiene apoyos solidarios.',
            self::Failed => 'Falló el proveedor de IA o el proceso; ver el detalle.',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Queued, self::Running => 'info',
            self::NoPairs, self::NoPhotos, self::Ineligible => 'muted',
            self::Disabled, self::Failed => 'danger',
        };
    }

    public function isFinished(): bool
    {
        return ! in_array($this, [self::Queued, self::Running], true);
    }
}
