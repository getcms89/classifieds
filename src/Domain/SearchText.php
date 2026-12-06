<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

use Symfony\Component\String\UnicodeString;

final class SearchText
{
    public static function fold(string $value): string
    {
        return (new UnicodeString($value))->ascii()->lower()->toString();
    }
}
