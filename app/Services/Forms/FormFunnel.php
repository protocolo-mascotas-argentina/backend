<?php

namespace App\Services\Forms;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Models\FormFunnelEvent;
use App\Models\FormSubmission;
use App\Models\User;
use App\Utils\Enums\FormType;
use Illuminate\Support\Carbon;

/**
 * Writes the funnel of the lost and found forms: who opened a form, how far
 * they got, which question stopped them, and whether they sent it.
 *
 * The form type and the person always come from the server-side "opened" row,
 * never from the browser, and a report about a form that was never opened is
 * dropped. Every write is idempotent and wrapped in rescue(): measuring the
 * form must never break it.
 */
class FormFunnel
{
    /**
     * Forms whose funnel is measured. Every other form is left alone.
     *
     * @var list<FormType>
     */
    public const FORM_TYPES = [
        FormType::LOST_DOG,
        FormType::LOST_CAT,
        FormType::FOUND_DOG,
        FormType::FOUND_CAT,
    ];

    public function opened(
        string $eventId,
        FormType $formType,
        ?User $user,
        FormFunnelVariant $variant = FormFunnelVariant::Wizard,
    ): void {
        if (! in_array($formType, self::FORM_TYPES, true)) {
            return;
        }

        $this->write($eventId, $formType, $variant, $user?->id, FormFunnelStage::Opened);
    }

    /**
     * A moment reported by the wizard in the browser.
     */
    public function report(string $eventId, FormFunnelStage $stage, string $step = '', string $field = ''): void
    {
        if (! in_array($stage, FormFunnelStage::reportable(), true)) {
            return;
        }

        $opened = $this->openedRow($eventId);

        if ($opened === null) {
            return;
        }

        $this->write($eventId, $opened->form_type, $opened->variant, $opened->user_id, $stage, $step, $field);
    }

    /**
     * A moment of the quick form's review, which only the server knows about.
     */
    public function record(string $eventId, FormFunnelStage $stage): void
    {
        if (! in_array($stage, FormFunnelStage::quickReview(), true)) {
            return;
        }

        $opened = $this->openedRow($eventId);

        if ($opened === null) {
            return;
        }

        $this->write($eventId, $opened->form_type, $opened->variant, $opened->user_id, $stage);
    }

    public function submitted(FormSubmission $submission): void
    {
        $opened = $this->openedRow($submission->event_id);

        if ($opened === null) {
            return;
        }

        $this->write($submission->event_id, $opened->form_type, $opened->variant, $opened->user_id, FormFunnelStage::Submitted);
    }

    private function openedRow(string $eventId): ?FormFunnelEvent
    {
        return FormFunnelEvent::query()
            ->where('event_id', $eventId)
            ->where('stage', FormFunnelStage::Opened)
            ->first();
    }

    private function write(
        string $eventId,
        FormType $formType,
        FormFunnelVariant $variant,
        ?int $userId,
        FormFunnelStage $stage,
        string $step = '',
        string $field = '',
    ): void {
        rescue(fn () => FormFunnelEvent::query()->insertOrIgnore([
            'event_id' => $eventId,
            'form_type' => $formType->value,
            'variant' => $variant->value,
            'user_id' => $userId,
            'stage' => $stage->value,
            'step' => $step,
            'field' => $field,
            'occurred_at' => Carbon::now(),
        ]), report: true);
    }
}
