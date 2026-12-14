<?php

namespace Ameen\ArabicSlug\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string make(?string $text, array $options = [])
 *
 * @see \Ameen\ArabicSlug\ArabicSlugger
 */
class ArabicSlug extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ameen\ArabicSlug\ArabicSlugger::class;
    }
}
