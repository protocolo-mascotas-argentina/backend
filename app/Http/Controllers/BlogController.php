<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;

class BlogController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function index(): View
    {
        $posts = BlogPost::published()
            ->with('author')
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        $this->seoManager->apply(
            'Blog - Noticias y Novedades',
            asset('/storage/site/opengraph/blog.png'),
            'Consejos, historias y actualizaciones sobre el rescate de mascotas en Argentina'
        );

        return view('blog.index', compact('posts'));
    }

    public function show(string $slug): View
    {
        $post = BlogPost::where('slug', $slug)
            ->published()
            ->with('author')
            ->firstOrFail();

        $this->seoManager->apply(
            $post->meta_title,
            $post->getFirstMediaUrl('featured', 'og') ?: $post->getFeaturedImageUrl(),
            $post->meta_description
        );

        return view('blog.show', compact('post'));
    }
}
