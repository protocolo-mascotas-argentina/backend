<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;

class EbookController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    private function canViewDraftEbooks(): bool
    {
        return auth()->check() && auth()->user()->hasRole(['admin', 'moderator']);
    }

    public function index(): View
    {
        $ebooks = Ebook::published()
            ->with('author')
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        $this->seoManager->apply(
            'Ebooks - Guías y Recursos',
            asset('/storage/site/opengraph/ebooks.png'),
            'Guías completas y recursos sobre el cuidado y búsqueda de mascotas perdidas'
        );

        return view('ebooks.index', compact('ebooks'));
    }

    public function show(string $slug): View
    {
        $query = Ebook::where('slug', $slug)->with('author');

        if (! $this->canViewDraftEbooks()) {
            $query->published();
        }

        $ebook = $query->firstOrFail();

        $progress = auth()->check()
            ? $ebook->progressForUser(auth()->user())
            : null;

        $this->seoManager->apply(
            $ebook->meta_title,
            $ebook->getFirstMediaUrl('cover', 'og') ?: $ebook->getCoverImageUrl(),
            $ebook->meta_description
        );

        return view('ebooks.show', compact('ebook', 'progress'));
    }

    public function read(string $slug): View
    {
        $query = Ebook::where('slug', $slug)->with('author');

        if (! $this->canViewDraftEbooks()) {
            $query->published();
        }

        $ebook = $query->firstOrFail();

        $progress = auth()->check()
            ? $ebook->progressForUser(auth()->user())
            : null;

        $this->seoManager->apply(
            'Leyendo: '.$ebook->meta_title,
            $ebook->getFirstMediaUrl('cover', 'og') ?: $ebook->getCoverImageUrl(),
            $ebook->meta_description
        );

        return view('ebooks.read', compact('ebook', 'progress'));
    }
}
