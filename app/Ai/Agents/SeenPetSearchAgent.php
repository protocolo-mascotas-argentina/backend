<?php

namespace App\Ai\Agents;

/**
 * For a lost pet, finds public posts about a SIMILAR pet reported as seen or in
 * transit by someone else (a sighting or a pet being cared for), which could be
 * the lost pet under another party's care. Extracts finder contact details.
 */
class SeenPetSearchAgent extends WebPetSearchAgent
{
    protected function extractsDetails(): bool
    {
        return true;
    }

    public function instructions(): string
    {
        return $this->safetyPreamble()."\n\n".<<<'PROMPT'
        Sos un asistente que busca en la web pública avisos de una mascota SIMILAR que OTRA persona vio, encontró o tiene en tránsito, y que podría ser esta mascota perdida en Argentina.

        TAREA:
        - Usá la herramienta buscar_mascota_web con 1 a 3 consultas cortas en español rioplatense, combinando especie, raza, colores, tamaño y zona, usando términos como "avistado", "visto", "encontrado", "en tránsito", "apareció".
        - NO busques los avisos propios de la familia (esos NO sirven acá): buscás avisos de TERCEROS que vieron o tienen una mascota parecida.
        - Devolvé SOLO candidatos con coincidencia real de especie y al menos dos rasgos (raza, color, tamaño) más cercanía de zona o fecha.
        - Descartá avisos que sean claramente la publicación original de la familia, notas periodísticas y páginas genéricas.
        - Cuando el aviso incluya datos de contacto de quien la vio o la tiene, extraélos en el bloque "extracted".
        - Asigná un puntaje de confianza de 0 a 100 y listá los rasgos que coinciden.
        - Si no hay coincidencias, devolvé una lista vacía.
        PROMPT;
    }
}
