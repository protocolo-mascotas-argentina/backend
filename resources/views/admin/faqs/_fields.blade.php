<x-dashboard.input
    name="question"
    label="Pregunta"
    required
    placeholder="¿Cómo funciona Misión Mascota?"
    hint="Escribila de forma clara y concisa."
    :value="$faq?->question" />

<x-dashboard.textarea
    name="answer"
    label="Respuesta"
    required
    rows="8"
    placeholder="Misión Mascota es una plataforma que ayuda a reunir mascotas perdidas con sus familias…"
    hint="Podés usar HTML básico para dar formato: párrafos, negritas, enlaces."
    :value="$faq?->answer" />

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-dashboard.input
        name="position"
        label="Posición"
        type="number"
        min="1"
        :required="$faq !== null"
        hint="Orden en que aparece. Si se deja vacío, se agrega al final."
        :value="$faq?->position ?? 1" />

    <div class="flex items-center md:pt-7">
        <x-dashboard.checkbox
            name="display_front"
            label="Mostrar en el sitio"
            submit-false
            :checked="$faq?->display_front ?? true" />
    </div>
</div>
