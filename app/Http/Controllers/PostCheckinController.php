<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostCheckinAnswerRequest;
use App\Models\PostCheckin;
use App\Services\Checkin\CheckinQuestionnaire;
use App\Services\Checkin\RecordCheckinAnswer;
use App\Utils\Enums\PostCheckinAnswer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The page behind the check-in email. Reached with an opaque token, so the
 * family or the transit home can answer without an account.
 */
class PostCheckinController extends Controller
{
    public function __construct(private CheckinQuestionnaire $questionnaire) {}

    public function show(PostCheckin $postCheckin): View
    {
        $post = $postCheckin->post;

        abort_if($post === null, 404, 'Este chequeo ya no tiene una publicación asociada.');

        if ($postCheckin->opened_at === null) {
            $postCheckin->update(['opened_at' => now()]);
        }

        return view('checkins.show', [
            'checkin' => $postCheckin,
            'post' => $post,
            'pet' => $post->petable,
            'petName' => $this->questionnaire->petName($post),
            'question' => $this->questionnaire->question($post),
            'intro' => $this->questionnaire->intro($post),
            'notePrompt' => $this->questionnaire->notePrompt($post),
            'options' => $this->questionnaire->options($post),
            'preselected' => (string) request()->query('opcion', ''),
        ]);
    }

    public function store(PostCheckinAnswerRequest $request, PostCheckin $postCheckin, RecordCheckinAnswer $recorder): RedirectResponse
    {
        $post = $postCheckin->post;

        abort_if($post === null, 404, 'Este chequeo ya no tiene una publicación asociada.');

        if ($postCheckin->isAnswered()) {
            return redirect()->route('post-checkin.show', $postCheckin)
                ->with('error', 'Ya habíamos recibido tu respuesta. Si querés corregirla, escribinos.');
        }

        if ($postCheckin->isExpired()) {
            return redirect()->route('post-checkin.show', $postCheckin)
                ->with('error', 'Este enlace venció. Escribinos y te mandamos uno nuevo.');
        }

        $answer = PostCheckinAnswer::from((string) $request->validated('answer'));

        $recorder->handle($postCheckin, $answer, $request->validated('note'));

        if ($answer === PostCheckinAnswer::Reunited) {
            return redirect()->route('pet.action.reunited.create', $post->petable_id)
                ->with('success', 'Gracias. Contanos cómo fue el reencuentro para cerrar el aviso como corresponde.');
        }

        return redirect()->route('post-checkin.show', $postCheckin)
            ->with('success', '¡Gracias! Registramos tu respuesta.');
    }
}
