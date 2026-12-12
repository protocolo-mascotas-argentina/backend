<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateFormSubmissionRequest;
use App\Models\FormSubmission;
use App\Utils\Forms\SubmissionPayloadSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Lets an operator correct a submission payload before (or after) it is turned
 * into a post. Corrections are written straight onto the payload, so the record
 * stops being the untouched copy of what the family typed: the screen is gated
 * behind the `system` permission for that reason.
 */
class EditSubmissionController extends Controller
{
    public function edit(FormSubmission $formSubmission): View
    {
        $this->authorize('system');

        $payload = $formSubmission->getPayload();

        return view('admin.submissions.edit', [
            'formSubmission' => $formSubmission,
            'groups' => $this->buildGroups($payload),
            'extraKeys' => $this->extraKeys($payload),
            'rawPayload' => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function update(UpdateFormSubmissionRequest $request, FormSubmission $formSubmission): RedirectResponse
    {
        $this->authorize('system');

        $payload = $request->input('mode') === 'json'
            ? (array) json_decode((string) $request->input('payload'), true)
            : array_merge($formSubmission->getPayload(), $request->editableFields());

        $formSubmission->payload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $formSubmission->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'token' => $formSubmission->event_id,
                'mode' => $request->input('mode'),
            ])
            ->log("editó el formulario {$formSubmission->event_id}");

        return redirect()
            ->route('admin.submissions.edit', $formSubmission)
            ->with('status', 'Formulario actualizado.');
    }

    /**
     * Flatten the schema into something the view can render without logic:
     * every field already carries its current value and, for selects, an option
     * list that keeps whatever unexpected value the payload holds.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, array<int, array{key: string, label: string, type: string, value: string|null, hint: string|null, options: array<array-key, string>}>>
     */
    private function buildGroups(array $payload): array
    {
        $groups = [];

        foreach (SubmissionPayloadSchema::resolvedGroups() as $groupLabel => $fields) {
            foreach ($fields as $key => $field) {
                $value = $payload[$key] ?? null;
                $value = is_scalar($value) ? (string) $value : null;

                // The controls are named `fields[key]`, which `old()` cannot
                // resolve on its own, so the repopulated value is picked here.
                $value = old("fields.{$key}", $value);

                $options = $field['options'] ?? [];

                if ($field['type'] === 'select' && $value !== null && $value !== '' && ! array_key_exists($value, $options)) {
                    $options[$value] = "{$value} (valor actual)";
                }

                $groups[$groupLabel][] = [
                    'key' => $key,
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'value' => $value,
                    'hint' => $field['hint'] ?? null,
                    'options' => $options,
                ];
            }
        }

        return $groups;
    }

    /**
     * Payload keys the grouped editor does not own, so the view can warn that
     * they are only reachable from the raw JSON box.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, string>
     */
    private function extraKeys(array $payload): array
    {
        $known = array_merge(SubmissionPayloadSchema::keys(), SubmissionPayloadSchema::readOnlyKeys());

        return array_values(array_diff(array_keys($payload), $known));
    }
}
