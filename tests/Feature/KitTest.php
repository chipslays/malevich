<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Malevich\Playground\Playground;

function kitFiles(): array
{
    $files = [];

    foreach ((new Filesystem)->allFiles(dirname(__DIR__, 2).'/resources/kit') as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            $name = str_replace(['/', '\\'], '.', substr($file->getRelativePathname(), 0, -strlen('.blade.php')));
            $files[$name] = [$file->getPathname(), $name];
        }
    }

    return $files;
}

beforeEach(function () {
    Blade::anonymousComponentPath(dirname(__DIR__, 2).'/resources/kit', 'kit');
});

describe('every component', function () {
    it('renders every value of every option', function (string $file, string $name) {
        $name = str_ends_with($name, '.index') ? substr($name, 0, -strlen('.index')) : $name;
        $component = Playground::make()->components()['kit::'.$name] ?? null;

        expect($component['file'] ?? null)->toBe(realpath($file));

        foreach ($component['options'] as $option => $values) {
            foreach ($values as $value) {
                $binding = in_array($value, ['true', 'false'], true) ? $value : "'{$value}'";

                expect($this->render("<x-kit::{$name} :{$option}=\"{$binding}\">Text</x-kit::{$name}>"))
                    ->toContain('class="');
            }
        }
    })->with(fn () => kitFiles());

    it('has a usage example for the playground', function (string $file) {
        expect(Playground::make()->example($file))->not->toBeNull();
    })->with(fn () => kitFiles());
});

describe('button', function () {
    it('is a button, a link with href, and busy while loading', function () {
        expect($this->render('<x-kit::button>Save</x-kit::button>'))
            ->toContain('<button')->toContain('type="button"');

        expect($this->render('<x-kit::button href="/pricing">Pricing</x-kit::button>'))
            ->toContain('<a')->toContain('href="/pricing"');

        expect($this->render('<x-kit::button loading>Saving</x-kit::button>'))
            ->toContain('aria-busy="true"')->toContain('animate-spin')->toContain('pointer-events-none');
    });
});
