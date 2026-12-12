<?php

namespace App\Services\Dashboard;

use App\Enums\DashboardPersona;
use App\Models\User;

class DashboardMenu
{
    /**
     * Sidebar sections for a persona, filtered by what the user may reach.
     *
     * Passing no user returns the unfiltered menu, which is what the persona
     * previews and the tests rely on.
     *
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    public function for(DashboardPersona $persona, ?User $user = null): array
    {
        $sections = match ($persona) {
            DashboardPersona::Newcomer => $this->newcomer(),
            DashboardPersona::Root => $this->root(),
            DashboardPersona::Moderator => $this->moderator(),
            DashboardPersona::Family => $this->family(),
            DashboardPersona::Transit => $this->transit(),
        };

        if ($user === null) {
            return $sections;
        }

        return $this->filterForUser($sections, $user);
    }

    /**
     * Drop the items the user cannot reach, then the sections left empty.
     *
     * @param  array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>  $sections
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    protected function filterForUser(array $sections, User $user): array
    {
        $visible = [];

        foreach ($sections as $section) {
            $items = array_values(array_filter(
                $section['items'],
                fn (array $item): bool => $this->isVisibleTo($item, $user)
            ));

            if ($items === []) {
                continue;
            }

            $section['items'] = $items;
            $visible[] = $section;
        }

        return $visible;
    }

    /**
     * @param  array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}  $item
     */
    protected function isVisibleTo(array $item, User $user): bool
    {
        if (isset($item['permission']) && ! $user->can($item['permission'])) {
            return false;
        }

        if (isset($item['role']) && ! $user->hasRole(explode('|', $item['role']))) {
            return false;
        }

        return true;
    }

    /**
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    protected function newcomer(): array
    {
        return [
            [
                'label' => 'Explorar',
                'items' => [
                    ['label' => 'Mascotas publicadas', 'url' => route('browse-pets.index'), 'icon' => 'grid'],
                    ['label' => 'Buscar', 'url' => route('search-pets.index'), 'icon' => 'search'],
                    ['label' => 'Comunidad', 'url' => route('community.index'), 'icon' => 'users'],
                    ['label' => 'Reencuentros', 'url' => route('reunions.index'), 'icon' => 'heart'],
                    ['label' => 'Cómo funciona', 'url' => route('how-it-works'), 'icon' => 'book'],
                ],
            ],
            [
                'label' => 'Mi cuenta',
                'items' => [
                    ['label' => 'Inicio', 'url' => route('dashboard'), 'icon' => 'home'],
                    ['label' => 'Mis mascotas', 'url' => route('pets.mine'), 'icon' => 'paw'],
                    ['label' => 'Perfil público', 'url' => route('user.profile.edit'), 'icon' => 'user'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    protected function family(): array
    {
        return [
            [
                'label' => 'Mi búsqueda',
                'items' => [
                    ['label' => 'Panel', 'url' => route('dashboard'), 'icon' => 'home'],
                    ['label' => 'Mis coincidencias', 'url' => route('match-cases.index'), 'icon' => 'search'],
                    ['label' => 'Mascotas encontradas', 'url' => route('listing.found.index'), 'icon' => 'sparkles'],
                    ['label' => 'Avistamientos', 'url' => route('listing.seen.index'), 'icon' => 'eye'],
                    ['label' => 'Reencuentros', 'url' => route('reunions.index'), 'icon' => 'heart'],
                ],
            ],
            [
                'label' => 'Difundir',
                'items' => [
                    ['label' => 'Generador de carteles', 'url' => route('poster-studio.index'), 'icon' => 'poster'],
                    ['label' => 'Red local', 'url' => route('local-network.index'), 'icon' => 'network'],
                    ['label' => 'Agrupaciones', 'url' => route('gatherings.index'), 'icon' => 'users'],
                ],
            ],
            [
                'label' => 'Mi cuenta',
                'items' => [
                    ['label' => 'Mensajes', 'url' => route('inbox.index'), 'icon' => 'mail'],
                    ['label' => 'Mis mascotas', 'url' => route('pets.mine'), 'icon' => 'paw'],
                    ['label' => 'Perfil público', 'url' => route('user.profile.edit'), 'icon' => 'user'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    protected function transit(): array
    {
        return [
            [
                'label' => 'La mascota',
                'items' => [
                    ['label' => 'Panel', 'url' => route('dashboard'), 'icon' => 'home'],
                    ['label' => 'Mis coincidencias', 'url' => route('match-cases.index'), 'icon' => 'search'],
                    ['label' => 'Mascotas perdidas', 'url' => route('listing.lost.index'), 'icon' => 'sparkles'],
                ],
            ],
            [
                'label' => 'Comunidad',
                'items' => [
                    ['label' => 'Reencuentros', 'url' => route('reunions.index'), 'icon' => 'heart'],
                    ['label' => 'Redes locales', 'url' => route('local-network.index'), 'icon' => 'network'],
                    ['label' => 'Agrupaciones', 'url' => route('gatherings.index'), 'icon' => 'users'],
                ],
            ],
            [
                'label' => 'Mi cuenta',
                'items' => [
                    ['label' => 'Mensajes', 'url' => route('inbox.index'), 'icon' => 'mail'],
                    ['label' => 'Mis mascotas', 'url' => route('pets.mine'), 'icon' => 'paw'],
                    ['label' => 'Perfil público', 'url' => route('user.profile.edit'), 'icon' => 'user'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    protected function moderator(): array
    {
        return [
            [
                'label' => 'Operación',
                'items' => [
                    ['label' => 'Panel', 'url' => route('dashboard'), 'icon' => 'home'],
                    ['label' => 'Formularios', 'url' => route('admin.submissions.index'), 'icon' => 'inbox', 'permission' => 'view form submissions'],
                    ['label' => 'Triage de mascotas', 'url' => route('admin.pets.triage.index'), 'icon' => 'paw', 'permission' => 'view pet'],
                    ['label' => 'Coincidencias', 'url' => route('admin.match-cases.index'), 'icon' => 'search', 'permission' => 'manage posts'],
                    ['label' => 'Reservados por familias', 'url' => route('admin.case-review-spares.index'), 'icon' => 'eye', 'permission' => 'manage posts'],
                    ['label' => 'Listas de revisión', 'url' => route('admin.review-lists.index'), 'icon' => 'check', 'permission' => 'manage lists'],
                    ['label' => 'Chequeos de estado', 'url' => route('admin.checkins.index'), 'icon' => 'mail', 'permission' => 'manage posts'],
                    ['label' => 'Informe de casos', 'url' => route('admin.case-briefing.create'), 'icon' => 'document', 'permission' => 'manage posts'],
                    ['label' => 'Revisión de fotos', 'url' => route('admin.media-review.index'), 'icon' => 'eye', 'permission' => 'manage pet media'],
                    ['label' => 'Avistamientos rápidos', 'url' => route('admin.quick-sightings.index'), 'icon' => 'eye', 'permission' => 'view form submissions'],
                ],
            ],
            [
                'label' => 'Comunidad',
                'items' => [
                    ['label' => 'Usuarios', 'url' => route('admin.users.index'), 'icon' => 'users', 'permission' => 'view dashboard'],
                    ['label' => 'Mensajes', 'url' => route('admin.messages.index'), 'icon' => 'mail', 'permission' => 'view dashboard'],
                    ['label' => 'Reencuentros', 'url' => route('admin.reunited.index'), 'icon' => 'heart', 'permission' => 'view reunited'],
                    ['label' => 'Publicaciones', 'url' => route('admin.pets.index'), 'icon' => 'grid', 'permission' => 'view form submissions'],
                    ['label' => 'Recompensas', 'url' => route('admin.rewards.index'), 'icon' => 'heart', 'permission' => 'manage posts'],
                    ['label' => 'Familias de avisos', 'url' => route('admin.families.index'), 'icon' => 'users', 'permission' => 'manage posts'],
                    ['label' => 'Reputación', 'url' => route('admin.reputation.index'), 'icon' => 'heart', 'permission' => 'manage reputation'],
                    ['label' => 'Directorio de grupos', 'url' => route('admin.social-groups.index'), 'icon' => 'megaphone', 'permission' => 'manage social groups'],
                    ['label' => 'Enlaces externos', 'url' => route('admin.links.index'), 'icon' => 'link', 'permission' => 'add links'],
                ],
            ],
            [
                'label' => 'Motor',
                'items' => [
                    ['label' => 'Comparaciones', 'url' => route('admin.sightseeings.index'), 'icon' => 'sparkles', 'permission' => 'view form submissions'],
                    ['label' => 'Recorridos', 'url' => route('admin.journeys.index'), 'icon' => 'check', 'permission' => 'view form submissions'],
                    ['label' => 'Recordatorios', 'url' => route('admin.expiry-reminders.index'), 'icon' => 'clock', 'permission' => 'view form submissions'],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{label: string, items: array<int, array{label: string, url: string, icon: string, badge?: string, permission?: string, role?: string}>}>
     */
    protected function root(): array
    {
        return [
            [
                'label' => 'Plataforma',
                'items' => [
                    ['label' => 'Panel', 'url' => route('dashboard'), 'icon' => 'home'],
                    ['label' => 'Métricas', 'url' => route('admin.dashboard'), 'icon' => 'chart', 'permission' => 'view dashboard'],
                    ['label' => 'Reportes', 'url' => route('reports.index'), 'icon' => 'chart', 'permission' => 'system'],
                    ['label' => 'Reporte anual', 'url' => route('admin.yearly-report.index'), 'icon' => 'chart', 'permission' => 'system'],
                    ['label' => 'Actividad', 'url' => route('admin.system.activity.index'), 'icon' => 'pulse', 'permission' => 'view system activity'],
                    ['label' => 'Trabajos fallidos', 'url' => route('admin.system.failed-jobs.index'), 'icon' => 'warning', 'permission' => 'system'],
                    ['label' => 'Ejecuciones de jobs', 'url' => route('admin.system.job-runs.index'), 'icon' => 'clock', 'permission' => 'system'],
                    ['label' => 'Pedidos a la API', 'url' => route('admin.system.api.index'), 'icon' => 'pulse', 'permission' => 'system'],
                    ['label' => 'Publicaciones archivadas', 'url' => route('admin.system.tombstones.index'), 'icon' => 'clock', 'permission' => 'system'],
                    ['label' => 'Denuncias de la app', 'url' => route('admin.app-reports.index'), 'icon' => 'warning', 'permission' => 'moderate app content'],
                    ['label' => 'Violaciones de CSP', 'url' => route('admin.system.csp-violations.index'), 'icon' => 'warning', 'permission' => 'system'],
                    ['label' => 'Uso API/IA', 'url' => route('admin.ai-usage.index'), 'icon' => 'pulse', 'permission' => 'system'],
                    ['label' => 'Plataformas de intercambio', 'url' => route('admin.exchange-partners.index'), 'icon' => 'pulse', 'permission' => 'system'],
                    ['label' => 'Uso de emails', 'url' => route('admin.mailgun-usage.index'), 'icon' => 'pulse', 'permission' => 'system'],
                    ['label' => 'Tiempos de carga', 'url' => route('admin.form-timing.index'), 'icon' => 'clock', 'permission' => 'system'],
                    ['label' => 'Embudo de formularios', 'url' => route('admin.form-funnel.index'), 'icon' => 'chart', 'permission' => 'system'],
                    ['label' => 'MMN por provincia', 'url' => route('admin.province-summary.index'), 'icon' => 'map', 'permission' => 'system'],
                ],
            ],
            [
                'label' => 'Casos',
                'items' => [
                    ['label' => 'Formularios', 'url' => route('admin.submissions.index'), 'icon' => 'inbox', 'permission' => 'view form submissions'],
                    ['label' => 'Avistamientos rápidos', 'url' => route('admin.quick-sightings.index'), 'icon' => 'eye', 'permission' => 'view form submissions'],
                    ['label' => 'Comparar formularios', 'url' => route('admin.submissions.diff.index'), 'icon' => 'check', 'permission' => 'compare form submissions'],
                    ['label' => 'Buscar comparativa', 'url' => route('admin.comparisons.find.index'), 'icon' => 'search', 'permission' => 'manage posts'],
                    ['label' => 'Listas de revisión', 'url' => route('admin.review-lists.index'), 'icon' => 'check', 'permission' => 'manage lists'],
                    ['label' => 'Similitud de fotos', 'url' => route('admin.photo-similarity.index'), 'icon' => 'sparkles', 'permission' => 'manage posts'],
                    ['label' => 'Búsquedas por foto', 'url' => route('admin.photo-lookups.index'), 'icon' => 'search', 'permission' => 'system'],
                    ['label' => 'Búsquedas rápidas', 'url' => route('admin.quick-searches.index'), 'icon' => 'search', 'permission' => 'system'],
                    ['label' => 'Vitrinas de coincidencias', 'url' => route('admin.matching-showcases.index'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'Chequeos de estado', 'url' => route('admin.checkins.index'), 'icon' => 'mail', 'permission' => 'manage posts'],
                    ['label' => 'Informe de casos', 'url' => route('admin.case-briefing.create'), 'icon' => 'document', 'permission' => 'manage posts'],
                    ['label' => 'Revisión de fotos', 'url' => route('admin.media-review.index'), 'icon' => 'eye', 'permission' => 'manage pet media'],
                    ['label' => 'Publicaciones', 'url' => route('admin.pets.index'), 'icon' => 'paw', 'permission' => 'view form submissions'],
                    ['label' => 'Recompensas', 'url' => route('admin.rewards.index'), 'icon' => 'heart', 'permission' => 'manage posts'],
                    ['label' => 'Familias de avisos', 'url' => route('admin.families.index'), 'icon' => 'users', 'permission' => 'manage posts'],
                    ['label' => 'Triage de mascotas', 'url' => route('admin.pets.triage.index'), 'icon' => 'paw', 'permission' => 'view pet'],
                    ['label' => 'Buscar por señas', 'url' => route('admin.pet-features.search'), 'icon' => 'search', 'permission' => 'view private pet details'],
                    ['label' => 'Motor de comparaciones', 'url' => route('admin.sightseeings.index'), 'icon' => 'sparkles', 'permission' => 'view form submissions'],
                    ['label' => 'Reencuentros', 'url' => route('admin.reunited.index'), 'icon' => 'heart', 'permission' => 'view reunited'],
                    ['label' => 'Recordatorios', 'url' => route('admin.expiry-reminders.index'), 'icon' => 'clock', 'permission' => 'view form submissions'],
                    ['label' => 'Recorridos', 'url' => route('admin.journeys.index'), 'icon' => 'check', 'permission' => 'view form submissions'],
                ],
            ],
            [
                'label' => 'Búsqueda web',
                'items' => [
                    ['label' => 'Consola de búsqueda', 'url' => route('admin.web-search-console.index'), 'icon' => 'search', 'permission' => 'manage posts'],
                    ['label' => 'Hallazgos web', 'url' => route('admin.web-sightings.index'), 'icon' => 'eye', 'permission' => 'manage posts'],
                    ['label' => 'Ejecuciones', 'url' => route('admin.web-search-runs.index'), 'icon' => 'clock', 'permission' => 'manage posts'],
                    ['label' => 'Importaciones Instagram', 'url' => route('admin.external-posts.index'), 'icon' => 'grid', 'permission' => 'view form submissions'],
                ],
            ],
            [
                'label' => 'Comunidad',
                'items' => [
                    ['label' => 'Usuarios', 'url' => route('admin.users.index'), 'icon' => 'users', 'permission' => 'view dashboard'],
                    ['label' => 'Contactos', 'url' => route('admin.contacts.index'), 'icon' => 'user', 'permission' => 'view pet'],
                    ['label' => 'Testimonios', 'url' => route('admin.testimonials.index'), 'icon' => 'heart', 'permission' => 'view pet'],
                    ['label' => 'Mensajes', 'url' => route('admin.messages.index'), 'icon' => 'mail', 'permission' => 'view dashboard'],
                    ['label' => 'Redes locales', 'url' => route('admin.local-networks.index'), 'icon' => 'network', 'permission' => 'manage local networks'],
                    ['label' => 'Caminatas solidarias', 'url' => route('admin.search-walks.index'), 'icon' => 'map', 'permission' => 'manage local networks'],
                    ['label' => 'Charlas', 'url' => route('admin.meetups.index'), 'icon' => 'calendar', 'permission' => 'manage meetups'],
                    ['label' => 'Reputación', 'url' => route('admin.reputation.index'), 'icon' => 'heart', 'permission' => 'manage reputation'],
                    ['label' => 'Directorio de grupos', 'url' => route('admin.social-groups.index'), 'icon' => 'megaphone', 'permission' => 'manage social groups'],
                    ['label' => 'Mapa de cobertura', 'url' => route('admin.social-groups.map'), 'icon' => 'map', 'permission' => 'manage social groups'],
                    ['label' => 'Planes de difusión', 'url' => route('admin.outreach.index'), 'icon' => 'megaphone', 'permission' => 'manage social groups'],
                    ['label' => 'Archivos de calcos', 'url' => route('admin.calcos.requests.index'), 'icon' => 'poster', 'permission' => 'manage calco downloads'],
                    ['label' => 'Enlaces externos', 'url' => route('admin.links.index'), 'icon' => 'link', 'permission' => 'add links'],
                    ['label' => 'Comunidad de Telegram y WhatsApp', 'url' => route('admin.community.index'), 'icon' => 'users', 'permission' => 'system'],
                    ['label' => 'Boletines', 'url' => route('admin.newsletter.index'), 'icon' => 'mail', 'permission' => 'system'],
                ],
            ],
            [
                'label' => 'Negocio',
                'items' => [
                    ['label' => 'IDM', 'url' => route('admin.credentials.index'), 'icon' => 'shopping', 'permission' => 'manage posts'],
                    ['label' => 'Carteles generados', 'url' => route('admin.poster-images.index'), 'icon' => 'poster', 'permission' => 'manage orders'],
                    ['label' => 'Patrocinadores locales', 'url' => route('admin.sponsors.index'), 'icon' => 'megaphone', 'permission' => 'view sponsors'],
                    ['label' => 'Zonas', 'url' => route('admin.zones.index'), 'icon' => 'map', 'permission' => 'view sponsors'],
                    ['label' => 'Reportes de patrocinio', 'url' => route('admin.sponsors.reports.index'), 'icon' => 'grid', 'permission' => 'view sponsors'],
                ],
            ],
            [
                'label' => 'Sistema',
                'items' => [
                    ['label' => 'Etiquetas', 'url' => route('admin.tags.index'), 'icon' => 'grid', 'permission' => 'system'],
                    ['label' => 'Umbrales de comparación', 'url' => route('admin.matching.index'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'Publicar en Instagram', 'url' => route('admin.instagram.index'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'Avisos al celular', 'url' => route('admin.push.index'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'Velitas', 'url' => route('admin.velitas.index'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'App móvil', 'url' => route('admin.mobile-app.index'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'Publicación rápida', 'url' => route('admin.quick-post.index'), 'icon' => 'pencil', 'permission' => 'system'],
                    ['label' => 'Seguimiento de avistajes', 'url' => route('admin.quick-sighting-settings.index'), 'icon' => 'eye', 'permission' => 'system'],
                    ['label' => 'Señas particulares', 'url' => route('admin.pet-features.settings'), 'icon' => 'sparkles', 'permission' => 'system'],
                    ['label' => 'Recorrido del caso', 'url' => route('admin.journey.index'), 'icon' => 'check', 'permission' => 'system'],
                    ['label' => 'Anuncios', 'url' => route('system.announcements.index'), 'icon' => 'megaphone', 'permission' => 'system'],
                    ['label' => 'Avisos generales', 'url' => route('admin.general-notifications.index'), 'icon' => 'megaphone', 'permission' => 'system'],
                    ['label' => 'Uploads huérfanos', 'url' => route('admin.orphaned-uploads.index'), 'icon' => 'warning', 'role' => 'root'],
                    ['label' => 'Reportes de teléfonos', 'url' => route('admin.phone-reports.index'), 'icon' => 'inbox', 'permission' => 'view dashboard'],
                    ['label' => 'Seguimiento de usuarios', 'url' => route('admin.user-followup.index'), 'icon' => 'pulse', 'permission' => 'system'],
                    ['label' => 'Contanos sobre vos', 'url' => route('admin.intake.index'), 'icon' => 'users', 'permission' => 'system'],
                    ['label' => 'Lista de bloqueo', 'url' => route('admin.banned-identifiers.index'), 'icon' => 'warning', 'permission' => 'ban users'],
                    ['label' => 'Seguimiento de apps', 'url' => route('admin.followup-app-clients.index'), 'icon' => 'pulse', 'permission' => 'system'],
                ],
            ],
        ];
    }
}
