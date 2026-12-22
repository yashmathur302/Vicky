<?php

namespace App\Core\Enums;

enum Privacy: string
{
    case Public = 'public';
    case Friends = 'friends';
    case Private = 'private';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function icon(): string
    {
        return config("posts.privacy.{$this->value}.icon");
    }
}
