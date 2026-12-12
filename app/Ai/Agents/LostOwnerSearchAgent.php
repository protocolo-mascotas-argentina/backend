<?php

namespace App\Ai\Agents;

/**
 * For a found pet, finds the public LOST post from the owner who is searching
 * for it, so contact details, the pet's name and any reward can be recovered to
 * facilitate reunification. Extracts owner/pet/contact/reward details.
 */
class LostOwnerSearchAgent extends WebPetSearchAgent
{
    protected function extractsDetails(): bool
    {
        return true;
    }

    public function instructions(): string
    {
        return $this->safetyPreamble()."\n\n".<<<'PROMPT'
        Sos un asistente que busca en la web pública la publicación de una familia que BUSCA a su mascota PERDIDA y que podría ser esta mascota encontrada en Argentina.

        TAREA:
        - Usá la herramienta buscar_mascota_web con 1 a 3 consultas cortas en español rioplatense, combinando especie, raza, colores, tamaño y zona, usando términos como "perdido", "se busca", "extraviado", "perdida", "recompensa".
        - Buscás avisos de DUEÑOS que perdieron una mascota parecida a la encontrada, para recuperar sus datos de contacto y el nombre de la mascota.
        - Devolvé SOLO candidatos con coincidencia real de especie y al menos dos rasgos (raza, color, tamaño) más cercanía de zona o fecha.
        - Descartá avisos de mascotas encontradas/en adopción, notas periodísticas y páginas genéricas.
        - Extraé en el bloque "extracted" el nombre de la mascota, el nombre del dueño, el contacto (teléfono/WhatsApp) y la recompensa cuando aparezcan.
        - Asigná un puntaje de confianza de 0 a 100 y listá los rasgos que coinciden.
        - Si no hay coincidencias, devolvé una lista vacía.
        PROMPT;
    }
}
