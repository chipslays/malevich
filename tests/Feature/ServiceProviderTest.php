<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\ComponentAttributeBag;

it('merges the package configuration', function () {
    expect(config('malevich.default_target'))->toBe('default')
        ->and(config('malevich.options'))->toBe(['variant', 'size', 'color'])
        ->and(config('malevich.components.prefix'))->toBeNull();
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

it('boots the framework without loading the component library', function () {
    $commands = Artisan::all();

    expect($commands)->toHaveKeys(['malevich:install', 'make:malevich', 'malevich:lint'])
        ->not->toHaveKey('malevich:add')
        ->and(ServiceProvider::pathsToPublish(group: 'malevich:theme'))->toBe([])
        ->and(app('view')->exists('malevich::components.button.index'))->toBeFalse();
});
