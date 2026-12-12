<?php

namespace App\Services\Sitemap;

use App\Models\BlogPost;
use App\Models\Ebook;
use App\Models\Gathering;
use App\Models\Meetup;
use App\Models\Pet;
use App\Models\QuickSightseeing;
use App\Models\Testimonial;
use App\Models\Zone;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Arma el sitemap desde la base, sin recorrer el sitio por HTTP.
 *
 * El crawler tenía dos problemas: pedía cada página a nuestro propio servidor
 * (y a las 00:00 saturaba PHP-FPM), y sólo llegaba a las primeras páginas de
 * los listados paginados, así que la mayoría de las publicaciones nunca
 * entraba al sitemap. Las URLs ya las conocemos: salen de la base.
 */
class SitemapBuilder
{
    private const CHUNK_SIZE = 500;

    public function build(): Sitemap
    {
        $sitemap = Sitemap::create();

        $this->addStaticPages($sitemap);
        $this->addPetPosts($sitemap);
        $this->addBlogPosts($sitemap);
        $this->addEbooks($sitemap);
        $this->addGatherings($sitemap);
        $this->addMeetups($sitemap);
        $this->addTestimonials($sitemap);
        $this->addZones($sitemap);
        $this->addQuickSightseeings($sitemap);

        return $sitemap;
    }

    /**
     * Páginas fijas: se descubren solas desde el router, así que una página
     * nueva entra al sitemap sin tocar esta clase.
     */
    private function addStaticPages(Sitemap $sitemap): void
    {
        foreach ($this->publicStaticRoutes() as $route) {
            $isHome = $route->uri() === '/';

            $sitemap->add(
                Url::create(url($route->uri()))
                    ->setChangeFrequency($isHome ? Url::CHANGE_FREQUENCY_DAILY : Url::CHANGE_FREQUENCY_WEEKLY)
                    ->setPriority($isHome ? 1.0 : 0.7)
            );
        }
    }

    /**
     * @return array<int, Route>
     */
    public function publicStaticRoutes(): array
    {
        $routes = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }

            if (str_contains($route->uri(), '{')) {
                continue;
            }

            if ($this->isGated($route) || $this->isExcluded($route->uri())) {
                continue;
            }

            $routes[] = $route;
        }

        return $routes;
    }

    private function isGated(Route $route): bool
    {
        $middleware = $route->gatherMiddleware();

        if (array_intersect(['auth', 'verified', 'guest'], $middleware) !== []) {
            return true;
        }

        foreach ($middleware as $entry) {
            if (! is_string($entry)) {
                continue;
            }

            if (Str::startsWith($entry, ['can:', 'role:', 'permission:'])) {
                return true;
            }
        }

        return false;
    }

    private function isExcluded(string $uri): bool
    {
        return Str::is(config('sitemap.excluded_paths', []), $uri);
    }

    /**
     * Publicaciones de mascotas: entran todos los estados y todos los niveles
     * de privacidad, porque la ficha es pública en los tres (el nivel sólo
     * decide si se muestran los datos de contacto).
     */
    private function addPetPosts(Sitemap $sitemap): void
    {
        Pet::query()
            ->where(fn ($query) => $query
                ->whereHas('lostPet')
                ->orWhereHas('foundPet')
                ->orWhereHas('seenPet'))
            ->with(['lostPet', 'foundPet', 'seenPet'])
            ->chunkById(self::CHUNK_SIZE, function ($pets) use ($sitemap): void {
                foreach ($pets as $pet) {
                    $post = $pet->lostPet ?? $pet->foundPet ?? $pet->seenPet;

                    $sitemap->add(
                        Url::create(route('pet.profile', $pet))
                            ->setLastModificationDate($post->updated_at)
                            ->setChangeFrequency($this->changeFrequencyFor($post->status))
                            ->setPriority($this->priorityFor($post->status))
                    );
                }
            });
    }

    /**
     * Un caso abierto cambia todos los días; uno reencontrado ya no cambia,
     * pero la historia sigue teniendo valor. El resto son cierres.
     */
    private function changeFrequencyFor(?string $status): string
    {
        return match ($status) {
            PostStatus::ACTIVE->value => Url::CHANGE_FREQUENCY_DAILY,
            default => Url::CHANGE_FREQUENCY_MONTHLY,
        };
    }

    private function priorityFor(?string $status): float
    {
        return match ($status) {
            PostStatus::ACTIVE->value => 0.9,
            PostStatus::REUNITED->value => 0.7,
            default => 0.5,
        };
    }

    private function addBlogPosts(Sitemap $sitemap): void
    {
        BlogPost::published()
            ->orderBy('published_at', 'desc')
            ->chunkById(self::CHUNK_SIZE, fn ($posts) => $this->addEach(
                $sitemap,
                $posts,
                fn (BlogPost $post): string => route('blog.show', $post->slug),
                Url::CHANGE_FREQUENCY_WEEKLY,
                0.7
            ));
    }

    private function addEbooks(Sitemap $sitemap): void
    {
        Ebook::published()->chunkById(self::CHUNK_SIZE, fn ($ebooks) => $this->addEach(
            $sitemap,
            $ebooks,
            fn (Ebook $ebook): string => route('ebooks.show', $ebook->slug),
            Url::CHANGE_FREQUENCY_MONTHLY,
            0.6
        ));
    }

    private function addGatherings(Sitemap $sitemap): void
    {
        Gathering::active()->verified()->chunkById(self::CHUNK_SIZE, fn ($gatherings) => $this->addEach(
            $sitemap,
            $gatherings,
            fn (Gathering $gathering): string => route('gatherings.show', $gathering),
            Url::CHANGE_FREQUENCY_WEEKLY,
            0.6
        ));
    }

    /**
     * Charlas publicadas o canceladas: la ficha pública es un adelanto sin
     * detalles, los borradores responden 404.
     */
    private function addMeetups(Sitemap $sitemap): void
    {
        Meetup::listed()->chunkById(self::CHUNK_SIZE, fn ($meetups) => $this->addEach(
            $sitemap,
            $meetups,
            fn (Meetup $meetup): string => route('meetups.show', $meetup),
            Url::CHANGE_FREQUENCY_WEEKLY,
            0.5
        ));
    }

    /**
     * Sólo los testimonios que el equipo aprobó y para los que la familia dio
     * consentimiento: el resto responde 404.
     */
    private function addTestimonials(Sitemap $sitemap): void
    {
        Testimonial::query()
            ->where('approved', true)
            ->where('consent', true)
            ->chunkById(self::CHUNK_SIZE, fn ($testimonials) => $this->addEach(
                $sitemap,
                $testimonials,
                fn (Testimonial $testimonial): string => route('testimonials.show', $testimonial),
                Url::CHANGE_FREQUENCY_MONTHLY,
                0.5
            ));
    }

    private function addZones(Sitemap $sitemap): void
    {
        Zone::active()->chunkById(self::CHUNK_SIZE, fn ($zones) => $this->addEach(
            $sitemap,
            $zones,
            fn (Zone $zone): string => route('zones.show', $zone),
            Url::CHANGE_FREQUENCY_DAILY,
            0.7
        ));
    }

    private function addQuickSightseeings(Sitemap $sitemap): void
    {
        QuickSightseeing::visibleTo(null)->chunkById(self::CHUNK_SIZE, fn ($sightseeings) => $this->addEach(
            $sitemap,
            $sightseeings,
            fn (QuickSightseeing $sightseeing): string => route('quick-sightseeings.show', $sightseeing),
            Url::CHANGE_FREQUENCY_MONTHLY,
            0.5
        ));
    }

    /**
     * @template TModel of Model
     *
     * @param  iterable<int, TModel>  $records
     * @param  callable(TModel): string  $toUrl
     */
    private function addEach(Sitemap $sitemap, iterable $records, callable $toUrl, string $frequency, float $priority): void
    {
        foreach ($records as $record) {
            $sitemap->add(
                Url::create($toUrl($record))
                    ->setLastModificationDate($record->updated_at ?? now())
                    ->setChangeFrequency($frequency)
                    ->setPriority($priority)
            );
        }
    }
}
