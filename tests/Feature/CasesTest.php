<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ComponentAttributeBag;
use Malevich\Element;
use Malevich\Malevich;
use Malevich\Recipe;

enum ConditionalCaseSize: string
{
    case Compact = 'sm';
}

it('compiles @cases into a recipe declaration', function () {
    expect(Blade::compileString("@cases('variant', ['a' => ['default' => 'x']])"))
        ->toContain("->cases('variant', ['a' => ['default' => 'x']])");

    expect(Blade::compileString("@cases('size', ['sm' => 'px-2'], when: ['inset' => true])"))
        ->toContain("->cases('size', ['sm' => 'px-2'], when: ['inset' => true])");
});

it('styles every element of the chosen value from one declaration', function () {
    $teal = $this->render('<x-cased>Hi</x-cased>');

    expect($teal)
        ->toContain('<div class="flex bg-teal">')
        ->toContain('<span class="font-medium text-teal-100">Hi</span>')
        ->toContain('<i class="glow-teal"></i>')
        ->not->toContain('no glow');

    $graphite = $this->render('<x-cased variant="graphite">Hi</x-cased>');

    expect($graphite)
        ->toContain('<div class="flex bg-graphite">')
        ->toContain('<span class="font-medium text-white">Hi</span>')
        ->toContain('<b>no glow</b>')
        ->not->toContain('<i');
});

it('lets @styled guard a part that exists only in some variants', function () {
    expect($this->render('<x-cased variant="graphite">Hi</x-cased>'))->not->toContain('<i')
        ->and($this->render('<x-cased variant="teal">Hi</x-cased>'))->toContain('<i class="glow-teal">');
});

it('fills the same slots as one declaration per target', function () {
    $recipe = (new Recipe)->cases('variant', [
        'teal' => ['default' => 'a', 'title' => 'b'],
        'dark' => ['title' => 'c'],
    ]);

    expect($recipe->optionsFor('default'))->toBe(['variant' => ['teal' => 'a']])
        ->and($recipe->optionsFor('title'))->toBe(['variant' => ['teal' => 'b', 'dark' => 'c']]);
});

it('treats a plain value as classes of the root element', function () {
    $recipe = (new Recipe)->cases('variant', ['teal' => 'a b', 'dark' => ['c', 'd']]);

    expect($recipe->optionsFor('default'))->toBe(['variant' => ['teal' => 'a b', 'dark' => ['c', 'd']]]);
});

it('merges several declarations of the same option and value', function () {
    $recipe = (new Recipe)
        ->cases('variant', ['teal' => ['title' => ['a', 'hidden' => false]]])
        ->cases('variant', ['teal' => ['title' => 'b'], 'dark' => ['title' => 'c']]);

    expect($recipe->optionsFor('title'))->toBe(['variant' => ['teal' => 'a b', 'dark' => 'c']]);
});

it('keeps a catch-all value working', function () {
    $recipe = (new Recipe)->cases('variant', ['*' => ['title' => 'always']]);

    expect($recipe->optionsFor('title'))->toBe(['variant' => ['*' => 'always']]);
});

it('is picked up as an option, so the value never renders as an attribute', function () {
    expect($this->render('<x-cased variant="graphite">Hi</x-cased>'))->not->toContain('variant=');
});

it('declares cases on the bag when the template runs', function () {
    $bag = new ComponentAttributeBag;

    Blade::render("@php(\$attributes = \$bag)\n@cases('size', ['sm' => ['icon' => 'size-3']])", ['bag' => $bag]);

    expect(Malevich::recipe($bag)->optionsFor('icon'))->toBe(['size' => ['sm' => 'size-3']]);
});

it('adds to an earlier @variant, but is replaced by a later one', function () {
    $recipe = (new Recipe)
        ->option('variant', ['*' => 'base', 'teal' => 'a'])
        ->cases('variant', ['teal' => ['default' => 'b']]);

    expect($recipe->optionsFor('default'))->toBe(['variant' => ['*' => 'base', 'teal' => 'a b']]);

    $recipe->option('variant', ['teal' => 'c']);

    expect($recipe->optionsFor('default'))->toBe(['variant' => ['teal' => 'c']]);
});

it('adds conditional cases only when all shared conditions match', function () {
    expect($this->render('<x-conditional-cases variant="ghost" inset>Go</x-conditional-cases>'))
        ->toContain('<button class="h-8 -mx-2">', '<i class="size-3"></i>')
        ->not->toContain('inset=')->not->toContain('variant=')->not->toContain('-mx-2=');

    expect($this->render('<x-conditional-cases variant="link" size="lg" inset>Go</x-conditional-cases>'))
        ->toContain('<button class="h-12 -mx-5">', '<i class="size-5"></i>');

    expect($this->render('<x-conditional-cases inset>Go</x-conditional-cases>'))
        ->toContain('<button class="h-8">', '<i class="size-3"></i>')
        ->not->toContain('-mx-');

    expect($this->render('<x-conditional-cases variant="ghost">Go</x-conditional-cases>'))
        ->toContain('<button class="h-8">')->not->toContain('-mx-')->not->toContain('<i');
});

it('supports root boolean class maps and independently targeted conditional cases', function () {
    expect($this->render('<x-conditional-cases variant="ghost" inset icon-only icon:size="lg">Go</x-conditional-cases>'))
        ->toContain('<button class="h-8">', '<i class="size-5"></i>')
        ->not->toContain('-mx-')->not->toContain('icon:size=');
});

it('resolves shared conditions per target and lets slot options override them', function () {
    $bag = new ComponentAttributeBag(['size' => 'sm', 'icon:size' => 'lg', 'active' => false]);
    $recipe = Malevich::recipe($bag)->cases('size', [
        'sm' => ['icon' => 'small'],
        'lg' => ['icon' => 'large'],
    ], when: ['active' => false]);
    $icon = new Element($bag, 'icon', recipe: $recipe);

    expect($icon->toClasses())->toBe('large')
        ->and($icon->slot(new ComponentAttributeBag(['size' => 'sm']))->toClasses())->toBe('small')
        ->and($icon->use(['active' => true])->toClasses())->toBe('');
});

it('combines wildcard conditional cases with conditions on the same option', function () {
    $bag = new ComponentAttributeBag(['size' => 'sm', 'active' => true]);
    $recipe = Malevich::recipe($bag)
        ->cases('size', ['*' => 'shared'], when: ['active' => true])
        ->cases('size', ['sm' => 'small', 'lg' => 'large'], when: ['size' => ['sm'], 'active' => true]);
    $element = new Element($bag, recipe: $recipe);

    expect($element->toClasses())->toBe('shared small')
        ->and($element->use(['size' => 'lg'])->toClasses())->toBe('shared')
        ->and($element->use(['active' => false])->toClasses())->toBe('');
});

it('keeps conditional-only options consumable and known in strict mode', function () {
    Malevich::strict();
    $bag = new ComponentAttributeBag(['density' => 'compact', 'active' => false]);
    Malevich::recipe($bag)->cases('density', ['compact' => ['px-2' => true]], when: ['active' => true]);

    expect((new Element($bag))->toHtml())->not->toContain('density=')->not->toContain('px-2')
        ->and((new Element($bag))->classesFor('density'))->toBe(['compact' => '']);
});

it('treats an empty when map as an ordinary additive cases declaration', function () {
    $recipe = (new Recipe)
        ->option('size', ['sm' => 'h-8'])
        ->cases('size', ['sm' => ['px-2' => true, 'hidden' => false]], when: []);

    expect($recipe->optionsFor('default')['size']['sm'])->toBe('h-8 px-2')
        ->and($recipe->compoundsFor('default'))->toBe([]);
});

it('matches missing, false and enum conditions without casting them to arrays', function () {
    $recipe = (new Recipe)
        ->compound(['active' => null], 'missing')
        ->compound(['active' => false], 'off')
        ->compound(['size' => [ConditionalCaseSize::Compact, 'lg']], 'available')
        ->cases('size', ['sm' => 'compact', 'lg' => 'large'], when: ['size' => ConditionalCaseSize::Compact])
        ->cases('size', ['*' => 'no-size'], when: ['size' => null]);
    $element = new Element(new ComponentAttributeBag, recipe: $recipe);

    expect($element->toClasses())->toBe('missing no-size')
        ->and($element->option('active', false)->toClasses())->toBe('off no-size')
        ->and($element->option('size', 'sm')->toClasses())->toBe('missing available compact')
        ->and($element->option('size', ConditionalCaseSize::Compact)->toClasses())->toBe('missing available compact')
        ->and($element->option('size', 'lg')->toClasses())->toBe('missing available')
        ->and($element->option('size', 'Compact')->toClasses())->toBe('missing');
});
