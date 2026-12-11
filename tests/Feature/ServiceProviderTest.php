<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\ComponentAttributeBag;

it('merges the package configuration', function () {
    expect(config('malevich.default_target'))->toBe('default')
        ->and(config('malevich.options'))->toBe(['variant', 'size', 'color'])
        ->and(config('malevich.path'))->toBe(resource_path('views/components'))
        ->and(config('malevich.prefix'))->toBeNull()
        ->and(config('malevich'))->not->toHaveKeys(['components', 'playground']);
});

it('registers the core attribute-bag macros', function () {
    expect(ComponentAttributeBag::hasMacro('for'))->toBeTrue()
        ->and(ComponentAttributeBag::hasMacro('use'))->toBeTrue()
        ->and(ComponentAttributeBag::hasMacro('option'))->toBeTrue()
        ->and(ComponentAttributeBag::hasMacro('classesFor'))->toBeTrue();
});

it('registers a macro for every option configured in malevich.options', function () {
    foreach (config('malevich.options') as $option) {
        expect(ComponentAttributeBag::hasMacro($option))->toBeTrue();
    }
});

it('boots the Blade engine with only its own commands and assets', function () {
    $commands = Artisan::all();

    expect($commands)->toHaveKeys(['malevich:install', 'make:malevich']);
    foreach (['malevich:add', 'malevich:lint'] as $command) {
        expect($commands)->not->toHaveKey($command);
    }

    foreach (['malevich:components-config', 'malevich:theme', 'malevich:primitive', 'malevich:components'] as $tag) {
        expect(ServiceProvider::pathsToPublish(group: $tag))->toBe([]);
    }

    expect(config('malevich.components'))->toBeNull()
        ->and(app('view')->exists('malevich::components.primitive'))->toBeFalse();
    $this->get('/malevich')->assertNotFound();
});
