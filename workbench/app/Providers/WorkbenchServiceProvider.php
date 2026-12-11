<?php

namespace Workbench\App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * Load sample components for the core playground without the component library.
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config([
            'malevich.data_attributes' => true,
            'malevich.debug' => true,
            'malevich.playground.enabled' => true,
            'malevich.playground.head' => '<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>',
        ]);
    }

    public function boot(): void
    {
        Blade::anonymousComponentPath(__DIR__.'/../../../tests/fixtures/playground', 'examples');
    }
}
