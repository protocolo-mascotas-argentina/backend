<?php

namespace App\Utils\Forms;

/**
 * Describes the payload keys an admin may correct from the panel.
 *
 * Submissions store a raw JSON blob whose shape varies per form version, so the
 * schema is advisory: keys listed here get a proper labelled control, anything
 * else stays untouched and is only reachable through the raw JSON editor.
 *
 * @phpstan-type FieldDefinition array{label: string, type: string, options?: array<array-key, string>, hint?: string}
 */
class SubmissionPayloadSchema
{
    /**
     * Editable keys grouped the way the form presents them.
     *
     * @return array<string, array<string, FieldDefinition>>
     */
    public static function groups(): array
    {
        return [
            'Mascota' => [
                'pet_name' => ['label' => 'Nombre', 'type' => 'text'],
                'pet_gender' => ['label' => 'Sexo', 'type' => 'select', 'options' => [
                    'M' => 'Macho', 'F' => 'Hembra', 'U' => 'Indeterminado',
                ]],
                'pet_breed' => ['label' => 'Raza (texto libre)', 'type' => 'text'],
                'pet_breed_id' => ['label' => 'Raza (ID)', 'type' => 'number'],
                'pet_is_pure_bred' => ['label' => 'De raza pura', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No',
                ]],
                'pet_size' => ['label' => 'Porte', 'type' => 'select', 'options' => [
                    '1' => 'Mini / Toy', '2' => 'Pequeño', '3' => 'Mediano', '4' => 'Grande', '5' => 'Gigante',
                ]],
                'pet_coat_length' => ['label' => 'Largo del pelaje', 'type' => 'select', 'options' => [
                    '0' => 'Sin pelo', '1' => 'Pelo corto', '2' => 'Pelo medio', '3' => 'Pelo largo',
                ]],
                'pet_tail_length' => ['label' => 'Cola', 'type' => 'select', 'options' => [
                    '0' => 'Sin cola (cortada)', '1' => 'Con cola (natural)',
                ]],
                'pet_neutered' => ['label' => 'Castrado', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No', 'U' => 'Indeterminado',
                ]],
                'pet_coat_color_1' => ['label' => 'Color principal', 'type' => 'color'],
                'pet_coat_color_2' => ['label' => 'Color secundario', 'type' => 'color'],
                'pet_coat_color_3' => ['label' => 'Color adicional', 'type' => 'color'],
                'pet_eyes_color' => ['label' => 'Color de ojos', 'type' => 'color'],
                'pet_colors' => ['label' => 'Colores', 'type' => 'text', 'hint' => 'Separados por |. Si queda vacío se arma con los colores de pelaje.'],
                'pet_age' => ['label' => 'Edad', 'type' => 'number'],
                'pet_age_unit' => ['label' => 'Unidad de edad', 'type' => 'select', 'options' => [
                    'Y' => 'Años', 'M' => 'Meses',
                ]],
                'pet_age_estimate' => ['label' => 'Edad estimada', 'type' => 'select', 'options' => [
                    'P' => 'Cachorro (0 a 12 meses)',
                    'Y' => 'Adulto joven (1 a 3 años)',
                    'A' => 'Adulto (3 a 6 años)',
                    'M' => 'Adulto mayor (6 a 9 años)',
                    'S' => 'Senior (más de 9 años)',
                ]],
                'pet_remarks' => ['label' => 'Señas particulares', 'type' => 'textarea'],
            ],

            'Accesorios e identificación' => [
                'collar' => ['label' => 'Llevaba collar', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No', 'U' => 'Indeterminado',
                ]],
                'collar_color' => ['label' => 'Color del collar', 'type' => 'text'],
                'collar_description' => ['label' => 'Descripción del collar', 'type' => 'text'],
                'idtag' => ['label' => 'Llevaba chapita', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No', 'U' => 'Indeterminado',
                ]],
                'idtag_description' => ['label' => 'Descripción de la chapita', 'type' => 'text'],
                'microchip_id' => ['label' => 'Número de microchip', 'type' => 'text'],
                'microchip_provider' => ['label' => 'Proveedor del microchip', 'type' => 'text'],
                'microchip_registered_at' => ['label' => 'Registro del microchip', 'type' => 'date'],
            ],

            'Fecha del hecho' => [
                'day' => ['label' => 'Día', 'type' => 'number'],
                'month' => ['label' => 'Mes', 'type' => 'number'],
                'year' => ['label' => 'Año', 'type' => 'number'],
            ],

            'Lugar' => [
                'location_street' => ['label' => 'Calle', 'type' => 'text'],
                'location_number' => ['label' => 'Número', 'type' => 'text'],
                'location_extra' => ['label' => 'Referencia', 'type' => 'text'],
                'location_zone' => ['label' => 'Barrio / zona', 'type' => 'text'],
                'location_city' => ['label' => 'Ciudad', 'type' => 'text'],
                'location_state' => ['label' => 'Provincia', 'type' => 'select', 'options' => []],
                'location_postal_code' => ['label' => 'Código postal', 'type' => 'text'],
            ],

            'Contacto' => [
                'contact_name' => ['label' => 'Nombre', 'type' => 'text'],
                'contact_email' => ['label' => 'Email', 'type' => 'email'],
                'contact_phone' => ['label' => 'Teléfono', 'type' => 'text'],
                'contact_instagram' => ['label' => 'Instagram', 'type' => 'text'],
            ],

            'Enlaces' => [
                'link_facebook' => ['label' => 'Facebook', 'type' => 'url'],
                'link_instagram' => ['label' => 'Instagram', 'type' => 'url'],
                'link_other' => ['label' => 'Otra fuente', 'type' => 'url'],
            ],

            'Publicación' => [
                'privacy_level' => ['label' => 'Nivel de privacidad', 'type' => 'select', 'options' => [
                    '1' => '1 - Público',
                    '2' => '2 - Solo usuarios con publicaciones',
                    '3' => '3 - Solo administradores',
                ]],
                'inbox_choice' => ['label' => 'Buzón privado', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No',
                ]],
                'exchange_optin' => ['label' => 'Compartir con otras plataformas', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No',
                ], 'hint' => 'Sin el campo, se comparte: el consentimiento es por exclusión.'],
                'prayers_optin' => ['label' => 'Cadena de oración', 'type' => 'select', 'options' => [
                    '1' => 'Sí', '0' => 'No',
                ]],
                'search_walks_optin' => ['label' => 'Caminatas solidarias', 'type' => 'select', 'options' => [
                    '1' => 'Sí', '0' => 'No',
                ], 'hint' => 'Perdidos y encontrados. Sin el campo, no participa: es por adhesión.'],
                'reward_optin' => ['label' => 'Recompensa', 'type' => 'select', 'options' => [
                    'Y' => 'Sí', 'N' => 'No',
                ], 'hint' => 'Perdidos: la familia ofrece una (sólo se publica "Hay recompensa"). Encontrados: quien la tiene acepta una.'],
                'reward_type' => ['label' => 'Tipo de recompensa', 'type' => 'select', 'options' => [
                    'A' => 'A - Mención especial',
                    'B' => 'B - $1.000 ahora',
                    'C' => 'C - $30.000 bajo reencuentro',
                ], 'hint' => 'Sólo encontrados. En perdidos se ignora.'],
                'reward_amount' => ['label' => 'Monto de recompensa', 'type' => 'number', 'hint' => 'Privado: nunca se publica.'],
                'reward_text' => ['label' => 'Nota de la recompensa', 'type' => 'text', 'hint' => 'Sólo perdidos. Privada: nunca se publica.'],
                'storytelling' => ['label' => 'Relato', 'type' => 'textarea'],
                'reserved_details' => ['label' => 'Datos reservados', 'type' => 'textarea'],
                'additional_notes' => ['label' => 'Notas adicionales', 'type' => 'textarea'],
                'health_notes' => ['label' => 'Notas de salud', 'type' => 'textarea'],
                'personality_notes' => ['label' => 'Notas de carácter', 'type' => 'textarea'],
                'description' => ['label' => 'Descripción', 'type' => 'textarea'],
            ],
        ];
    }

    /**
     * Same map with the provinces resolved, so the view never touches config.
     *
     * @return array<string, array<string, FieldDefinition>>
     */
    public static function resolvedGroups(): array
    {
        $groups = self::groups();

        $states = array_keys(config('biz.geo.states', []));
        $groups['Lugar']['location_state']['options'] = array_combine($states, $states) ?: [];

        return $groups;
    }

    /**
     * Flat list of every key the grouped editor owns.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        $keys = [];

        foreach (self::groups() as $fields) {
            foreach (array_keys($fields) as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Payload keys that carry no meaning for a human editor and would only
     * invite mistakes: they stay in the payload but are never rendered.
     *
     * @return array<int, string>
     */
    public static function readOnlyKeys(): array
    {
        return [
            'uploaded_photos',
            'contribution_features',
            'contribution_amount',
            'contribution_extra_amount',
            'contribution_waive_base',
            'payment_plan',
            'background_id',
            '_token',
            'g-recaptcha-response',
        ];
    }
}
