<?php

namespace App\Enums;

/** Type d'une publication réellement présente sur une plateforme. */
enum MediaType: string
{
    case Video = 'video';
    case Short = 'short';
    case Reel = 'reel';
    case Image = 'image';
    case Carousel = 'carousel';
    case Story = 'story';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Vidéo',
            self::Short => 'Short',
            self::Reel => 'Reel',
            self::Image => 'Image',
            self::Carousel => 'Carrousel',
            self::Story => 'Story',
            self::Other => 'Autre',
        };
    }
}
