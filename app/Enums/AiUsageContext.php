<?php

namespace App\Enums;

use App\Models\AiUsage;

/**
 * Identifies which feature produced an {@see AiUsage} record, so cost
 * and token totals can be broken down per AI-powered surface of the platform.
 */
enum AiUsageContext: string
{
    case WebSearch = 'web_search';
    case PosterRefine = 'poster_refine';
    case PosterImage = 'poster_image';
    case Assistant = 'assistant';
    case PostSeo = 'post_seo';
    case InstagramImport = 'instagram_import';
    case SocialGroupDiscovery = 'social_group_discovery';
    case PetAttributes = 'pet_attributes';
    case PhotoSimilarity = 'photo_similarity';
    case PhotoLookup = 'photo_lookup';
    case QuickSearch = 'quick_search';
    case SearchIndex = 'search_index';
    case PetFeatures = 'pet_features';
    case QuickPostCheck = 'quick_post_check';
    case Huellar = 'huellar';

    public function label(): string
    {
        return match ($this) {
            self::WebSearch => 'Búsqueda web',
            self::PosterRefine => 'Revisión de carteles',
            self::PosterImage => 'Cartel con IA',
            self::Assistant => 'Asistente',
            self::PostSeo => 'Descripción SEO',
            self::InstagramImport => 'Importación de Instagram',
            self::SocialGroupDiscovery => 'Búsqueda de grupos',
            self::PetAttributes => 'Completado de atributos',
            self::PhotoSimilarity => 'Similitud de fotos',
            self::PhotoLookup => 'Búsqueda por foto',
            self::QuickSearch => 'Búsqueda rápida',
            self::SearchIndex => 'Índice de búsqueda',
            self::PetFeatures => 'Señas particulares',
            self::QuickPostCheck => 'Revisión de publicación rápida',
            self::Huellar => 'Análisis Huellar',
        };
    }
}
