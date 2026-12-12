<?php

namespace App\Utils\Enums;

enum ShopArticleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case SoldOut = 'sold_out';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Published => 'Publicado',
            self::SoldOut => 'Agotado',
            self::Archived => 'Archivado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'yellow',
            self::Published => 'green',
            self::SoldOut => 'orange',
            self::Archived => 'gray',
        };
    }
}
