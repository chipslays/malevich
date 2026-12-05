<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Malevich\MalevichServiceProvider;
use Malevich\Playground\Playground;

beforeEach(function () {
    $this->kitDestination = sys_get_temp_dir().'/malevich-add-'.uniqid();
    config(['malevich.components.path' => $this->kitDestination]);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->kitDestination);
});

it('copies the button directory into the configured directory', function () {
    $this->artisan('malevich:add', ['name' => 'button'])
        ->expectsOutputToContain('Kit component added.')
        ->expectsOutputToContain('<x-button>')
        ->expectsOutputToContain('<x-button.group>')
        ->assertSuccessful();

    expect(file_get_contents($this->kitDestination.'/button/index.blade.php'))
        ->toBe(file_get_contents(dirname(__DIR__, 2).'/resources/kit/button/index.blade.php'))
        ->and(file_get_contents($this->kitDestination.'/button/group.blade.php'))
        ->toBe(file_get_contents(dirname(__DIR__, 2).'/resources/kit/button/group.blade.php'));

    Blade::anonymousComponentPath($this->kitDestination, 'added');

    expect($this->render('<x-added::button>Save</x-added::button>'))
        ->toContain('<button', 'bg-primary-600', 'rounded-brand', 'Save');
});

it('accepts a Blade filename and reports the configured component prefix', function (string $name) {
    config(['malevich.components.prefix' => 'ui']);

    $this->artisan('malevich:add', ['name' => $name])
        ->expectsOutputToContain('<x-ui::button>')->assertSuccessful();

    expect($this->kitDestination.'/button/index.blade.php')->toBeFile();
})->with(['button.blade.php', 'button.index', 'button/index.blade.php']);

it('preserves existing components unless force is explicit', function () {
    $files = new Filesystem;
    $files->ensureDirectoryExists($this->kitDestination);
    $files->put($this->kitDestination.'/button.blade.php', 'custom button');

    $this->artisan('malevich:add', ['name' => 'button'])
        ->expectsOutputToContain('--force')->assertFailed();

    expect(file_get_contents($this->kitDestination.'/button.blade.php'))->toBe('custom button');

    $this->artisan('malevich:add', ['name' => 'button', '--force' => true])
        ->expectsOutputToContain('Kit component overwritten.')->assertSuccessful();

    expect(file_get_contents($this->kitDestination.'/button.blade.php'))
        ->toBe(file_get_contents(dirname(__DIR__, 2).'/resources/kit/button/index.blade.php'));
    expect($this->kitDestination.'/button/index.blade.php')->not->toBeFile();
});

it('lists available components for an unknown kit name without creating files', function () {
    $this->artisan('malevich:add', ['name' => 'missing'])
        ->expectsOutputToContain('does not exist')
        ->expectsOutputToContain('Available: button')->assertFailed();

    expect(is_dir($this->kitDestination))->toBeFalse();
});

it('rejects traversal and absolute paths', function (string $name) {
    $this->artisan('malevich:add', ['name' => $name])
        ->expectsOutputToContain('Invalid component name.')->assertFailed();

    expect(is_dir($this->kitDestination))->toBeFalse();
})->with(['../button', '..\\button', '/button', 'C:\\button', 'forms/../../button']);

it('rejects an empty destination setting', function () {
    config(['malevich.components.path' => '']);

    $this->artisan('malevich:add', ['name' => 'button'])
        ->expectsOutputToContain('Set malevich.components.path')->assertFailed();
});

it('does not replace a directory even when forced', function () {
    (new Filesystem)->ensureDirectoryExists($this->kitDestination.'/button.blade.php');

    $this->artisan('malevich:add', ['name' => 'button', '--force' => true])
        ->expectsOutputToContain('A directory already exists')->assertFailed();

    expect(is_dir($this->kitDestination.'/button.blade.php'))->toBeTrue();
});

it('lets you pick several kit components when no name is given', function () {
    $this->artisan('malevich:add')
        ->expectsChoice('Which kit components do you want to add?', ['button', 'input'], ['button', 'button/group', 'field', 'input'])
        ->expectsOutputToContain('Kit component added.')
        ->assertSuccessful();

    expect($this->kitDestination.'/button/index.blade.php')->toBeFile()
        ->and($this->kitDestination.'/input.blade.php')->toBeFile();
});

it('adds several named kit components at once', function () {
    $this->artisan('malevich:add', ['name' => ['button', 'input']])->assertSuccessful();

    expect($this->kitDestination.'/button/index.blade.php')->toBeFile()
        ->and($this->kitDestination.'/input.blade.php')->toBeFile();
});

it('adds the components a kit component needs', function () {
    $this->artisan('malevich:add', ['name' => 'input'])
        ->expectsOutputToContain('[field] is required')
        ->assertSuccessful();

    expect($this->kitDestination.'/input.blade.php')->toBeFile()
        ->and($this->kitDestination.'/field.blade.php')->toBeFile();
});

it('installs the nested button group and previews it with its namespaced buttons', function () {
    config(['malevich.components.prefix' => 'actions']);

    $this->artisan('malevich:add', ['name' => 'button'])
        ->expectsOutputToContain('<x-actions::button>')
        ->expectsOutputToContain('<x-actions::button.group>')
        ->assertSuccessful();

    expect($this->kitDestination.'/button/index.blade.php')->toBeFile()
        ->and($this->kitDestination.'/button/group.blade.php')->toBeFile();

    Blade::anonymousComponentPath($this->kitDestination, 'actions');

    $playground = Playground::make();
    $components = $playground->components();
    expect($components)->toHaveKeys(['actions::button', 'actions::button.group'])
        ->not->toHaveKey('actions::button.index');

    $preview = $playground->sheet('actions::button.group', $components['actions::button.group'])['default'];
    expect($preview->error)->toBeNull()
        ->and($preview->html)->toContain('role="group"', 'bg-secondary-50', 'data-button-borderless');
});

it('preserves a group already in the button directory unless force is explicit', function () {
    $files = new Filesystem;
    $group = $this->kitDestination.'/button/group.blade.php';
    $files->ensureDirectoryExists(dirname($group));
    $files->put($group, 'custom group');

    $this->artisan('malevich:add', ['name' => 'button'])->assertSuccessful();
    expect(file_get_contents($group))->toBe('custom group');

    $this->artisan('malevich:add', ['name' => 'button', '--force' => true])->assertSuccessful();
    expect(file_get_contents($group))->toBe(file_get_contents(dirname(__DIR__, 2).'/resources/kit/button/group.blade.php'));
});

it('uses an existing Blade button entry point when adding its group', function (string $path) {
    $files = new Filesystem;
    $button = $this->kitDestination.'/'.$path;
    $files->ensureDirectoryExists(dirname($button));
    $files->put($button, '<button>{{ $slot }}</button>');

    $this->artisan('malevich:add', ['name' => 'button.group', '--force' => true])
        ->doesntExpectOutputToContain('is required')
        ->assertSuccessful();

    Blade::anonymousComponentPath($this->kitDestination, 'actions');

    expect(file_get_contents($button))->toBe('<button>{{ $slot }}</button>')
        ->and($this->kitDestination.'/button/index.blade.php')->not->toBeFile()
        ->and($this->render('<x-actions::button.group><x-actions::button>Save</x-actions::button></x-actions::button.group>'))
        ->toContain('role="group"', '<button>Save</button>');
})->with(['button.blade.php', 'button/button.blade.php']);

it('keeps an existing dependency even when forced', function () {
    $files = new Filesystem;
    $files->ensureDirectoryExists($this->kitDestination);
    $files->put($this->kitDestination.'/field.blade.php', 'custom field');

    $this->artisan('malevich:add', ['name' => 'input', '--force' => true])
        ->doesntExpectOutputToContain('is required')
        ->assertSuccessful();

    expect(file_get_contents($this->kitDestination.'/field.blade.php'))->toBe('custom field')
        ->and($this->kitDestination.'/input.blade.php')->toBeFile();
});

it('does not add a dependency twice when it is also named', function () {
    $this->artisan('malevich:add', ['name' => ['input', 'field']])
        ->doesntExpectOutputToContain('is required')
        ->assertSuccessful();
});

it('leaves the dependent component unwritten when its dependency is a directory', function () {
    (new Filesystem)->ensureDirectoryExists($this->kitDestination.'/field.blade.php');

    $this->artisan('malevich:add', ['name' => 'input'])
        ->expectsOutputToContain('Cannot add [input] without its [field] component.')
        ->assertFailed();

    expect($this->kitDestination.'/input.blade.php')->not->toBeFile();
});

it('installs a kit that renders with renamed directives and without default options', function () {
    config(['malevich.components.prefix' => 'kit-audit', 'malevich.options' => [], 'malevich.directives.base' => 'styleBase', 'malevich.directives.attributes' => 'styleAttributes']);
    (new MalevichServiceProvider(app()))->boot();

    $this->artisan('malevich:add', ['name' => ['button', 'input']])->assertSuccessful();
    Blade::anonymousComponentPath($this->kitDestination, 'kit-audit');

    expect($this->render('<x-kit-audit::button>Save</x-kit-audit::button><x-kit-audit::input label="Email" />'))
        ->toContain('bg-primary-600', 'Save', 'Email');
});

it('points to the theme tokens until they are published', function () {
    $this->artisan('malevich:add', ['name' => 'button'])
        ->expectsOutputToContain('vendor:publish --tag=malevich:theme')
        ->assertSuccessful();
});

it('publishes the kit theme tokens', function () {
    $published = resource_path('css/vendor/malevich.css');

    try {
        $this->artisan('vendor:publish', ['--tag' => 'malevich:theme'])->assertSuccessful();

        expect(file_get_contents($published))
            ->toBe(file_get_contents(dirname(__DIR__, 2).'/resources/kit/theme.css'))
            ->toContain('@theme inline', '--radius-brand', '--color-primary-600', '--color-info-950');

        $this->artisan('malevich:add', ['name' => 'button', '--force' => true])
            ->doesntExpectOutputToContain('vendor:publish --tag=malevich:theme')
            ->assertSuccessful();
    } finally {
        @unlink($published);
    }
});
