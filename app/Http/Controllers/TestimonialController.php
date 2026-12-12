<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTestimonialRequest;
use App\Models\Testimonial;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function index(): View
    {
        $this->seoManager->apply('Testimonios que Inspiran', asset('/storage/site/opengraph/testimonios-mision-mascota.png'));

        $testimonials = Testimonial::query()
            ->where('consent', true)
            ->where('approved', true)
            ->orderByDesc('priority')
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('testimonials.index', ['testimonials' => $testimonials]);
    }

    public function show(Testimonial $testimonial): View
    {
        // Only show approved testimonials with consent
        if (! $testimonial->approved || ! $testimonial->consent) {
            abort(404);
        }

        // Create SEO title and description from testimonial content
        $title = "Testimonio de {$testimonial->person_name} y {$testimonial->pet_name}";
        $stars = str_repeat('🧡', $testimonial->rating);
        $description = "{$stars} {$testimonial->person_name} cuenta su historia con {$testimonial->pet_name} (Caso {$testimonial->case_number}): ".substr($testimonial->public_message, 0, 150).'...';

        $this->seoManager->apply($title, asset('/storage/site/opengraph/testimonios-mision-mascota.png'), $description);

        return view('testimonials.show', ['testimonial' => $testimonial]);
    }

    public function create(): View
    {
        $this->seoManager->apply('💖 Sumate, contá tu historia o ayudá a difundir.', asset('/storage/site/opengraph/dejar-testimonio-mision-mascota.png'));

        return view('testimonials.create');
    }

    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['approved'] = false;
        $data['priority'] = 5;

        $testimonial = Testimonial::create($data);

        activity()
            ->performedOn($testimonial)
            ->withProperties(['type' => 'success'])
            ->log('envió un nuevo testimonio');

        return redirect()
            ->route('testimonials.success', $testimonial)
            ->with('testimonial_created', true);
    }

    public function success(Testimonial $testimonial): View
    {
        $this->seoManager->apply('Gracias por tu Testimonio 💖', asset('/storage/site/opengraph/testimonios-mision-mascota.png'));

        return view('testimonials.success', ['testimonial' => $testimonial]);
    }
}
