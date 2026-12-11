<?php

use Illuminate\Filesystem\Filesystem;
use Malevich\MalevichServiceProvider;

beforeEach(function () {
    $this->path = sys_get_temp_dir().'/malevich-'.uniqid();
    config(['malevich.path' => $this->path]);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->path);
});

it('creates a component with every configured option', function () {
    config(['malevich.options' => ['variant', 'size', 'color', 'radius']]);

    $this->artisan('make:malevich', ['name' => 'button'])->assertSuccessful();

    $contents = file_get_contents($this->path.'/button.blade.php');

    expect($contents)
        ->toContain('@props([', "'variant' => null,", "'radius' => null,", "@base('')", '@color([', '@radius([', '<div @attributes>')
        ->not->toContain('{{ props }}')->not->toContain('{{ options }}')->not->toContain('{{ render }}');
});

it('creates nested components and accepts the .blade.php suffix', function () {
    $this->artisan('make:malevich', ['name' => 'forms/input.blade.php'])->assertSuccessful();

    expect($this->path.'/forms/input.blade.php')->toBeFile();
});

it('starts the component with a usage example', function () {
    $this->artisan('make:malevich', ['name' => 'forms/text-field'])->assertSuccessful();

    expect(file_get_contents($this->path.'/forms/text-field.blade.php'))
        ->toStartWith("{{--\n    <x-forms.text-field>Text Field</x-forms.text-field>\n--}}\n");
});

it('refuses to overwrite unless forced', function () {
    $this->artisan('make:malevich', ['name' => 'badge'])->assertSuccessful();
    $this->artisan('make:malevich', ['name' => 'badge'])->assertFailed();
    $this->artisan('make:malevich', ['name' => 'badge', '--force' => true])->assertSuccessful();
});

it('generates a component that renders', function () {
    (new MalevichServiceProvider(app()))->boot();
    $this->artisan('make:malevich', ['name' => 'box'])->assertSuccessful();

    expect($this->render('<x-box class="p-1">Hi</x-box>'))->toBe('<div class="p-1"> Hi </div>');
});

it('registers a configured prefix and finds a template generated in a new directory', function () {
    config(['malevich.prefix' => 'ui']);
    expect($this->path)->not->toBeDirectory();
    (new MalevichServiceProvider(app()))->boot();

    $this->artisan('make:malevich', ['name' => 'forms/badge'])
        ->expectsOutputToContain('<x-ui::forms.badge>')->assertSuccessful();

    expect(file_get_contents($this->path.'/forms/badge.blade.php'))->toContain('<x-ui::forms.badge>Badge</x-ui::forms.badge>')
        ->and($this->render('<x-ui::forms.badge class="p-1">Hi</x-ui::forms.badge>'))->toBe('<div class="p-1"> Hi </div>');
});

it('rejects component names that could leave the components folder', function (string $name) {
    $this->artisan('make:malevich', ['name' => $name])->assertFailed();
})->with(['C:/Windows/evil', 'foo bar', 'a$b', '"']);

it('neutralizes dots in component names', function () {
    $this->artisan('make:malevich', ['name' => '../../escape'])->assertSuccessful();

    expect($this->path.'/escape.blade.php')->toBeFile();
});
