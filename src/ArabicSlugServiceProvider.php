<?php

namespace Ameen\ArabicSlug;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;

class ArabicSlugServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/arabic-slug.php', 'arabic-slug');

        $this->app->singleton(ArabicSlugger::class, function ($app) {
            $config = $app['config']->get('arabic-slug');
            unset($config['model']);

            return new ArabicSlugger($config);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/arabic-slug.php' => config_path('arabic-slug.php')], 'arabic-slug-config');
        }

        Str::macro('arabicSlug', fn (?string $text, array $options = []) => app(ArabicSlugger::class)->make($text, $options));

        Stringable::macro('arabicSlug', function (array $options = []) {
            /** @var Stringable $this */
            return new Stringable(app(ArabicSlugger::class)->make($this->value, $options));
        });
    }
}
