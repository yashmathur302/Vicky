<?php

namespace App\Core\Enums;

enum ReactionType: string
{
    case Like = 'like';
    case Love = 'love';
    case Haha = 'haha';
    case Wow = 'wow';
    case Sad = 'sad';
    case Angry = 'angry';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
