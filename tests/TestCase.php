<?php

namespace Ameen\ArabicSlug\Tests;

use Ameen\ArabicSlug\ArabicSlugServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [ArabicSlugServiceProvider::class];
    }
}
