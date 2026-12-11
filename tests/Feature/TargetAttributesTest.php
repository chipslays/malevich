<?php

use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ViewException;
use Malevich\Element;
use Malevich\Malevich;
use Malevich\Support\TargetAttribute;

it('preserves application keys and values while restoring keys transported by Malevich', function () {
    $key = 'malevich-target-'.bin2hex('custom:event.enabled[false]');
    $applicationPhp = '<?php $labels = ['.var_export($key, true).' => "keep"]; ?>';

    expect(TargetAttribute::restore($applicationPhp))->toBe($applicationPhp)
        ->and($this->render($applicationPhp.'<x-passthrough custom:event.enabled[false]="save" :title="array_key_first($labels)" />'))
        ->toContain('custom:event.enabled[false]="save"', 'title="'.$key.'"');
});

it('passes arbitrary unowned namespaces and their modifiers through unchanged', function (string $component) {
    $html = $this->render('<x-'.$component.' wire:loading.attr="disabled" x:custom.flag[false]="x" x-on:click.once="open" analytics:track.once.rate[24].empty[]="save" :custom:event.enabled[false]="$value" />', ['value' => '<saved>']);

    expect($html)->toContain('wire:loading.attr="disabled"', 'x:custom.flag[false]="x"', 'x-on:click.once="open"', 'analytics:track.once.rate[24].empty[]="save"', 'custom:event.enabled[false]="&lt;saved&gt;"')
        ->not->toContain('malevich-target-')->not->toContain('malevichTarget');
})->with(['target-props', 'scoped-props', 'passthrough']);

it('allows any explicitly declared target namespace', function (string $target) {
    $bag = new ComponentAttributeBag([$target.':size' => 'lg', 'unrelated:size' => 'external']);
    Malevich::recipe($bag)->option('size', $target, ['lg' => 'large']);

    expect((new Element($bag, $target))->toClasses())->toBe('large');
    expect((new Element($bag))->toHtml())->toContain('unrelated:size="external"')->not->toContain($target.':size');
})->with(['wire', 'x', 'x-on', 'analytics']);

it('overrides a global option only on its target including compound conditions', function () {
    expect($this->render('<x-target-props size="xs" icon:size="xl" />'))
        ->toContain('<button class="root-xs">', '<i class="icon-xl large-icon">')
        ->not->toContain('icon:size=')->not->toContain('size="xs"');
});

it('supports bound values and target attributes without a class map', function () {
    expect($this->render('<x-target-props :icon:size="$size" icon:trailing="heart" icon:aria-label="Favorite" />', ['size' => 'xl']))
        ->toContain('icon-xl large-icon', 'trailing="heart"', 'aria-label="Favorite"', '<b>heart</b>')
        ->not->toContain('icon:trailing=')->not->toContain('icon:aria-label=');
});

it('parses boolean and valued modifiers without including them in HTML names', function () {
    expect($this->render('<x-target-props icon:trailing.mod1.mod2[value]="heart" />'))
        ->toContain('<b>heart</b>', '&quot;mod1&quot;:true', '&quot;mod2&quot;:&quot;value&quot;')
        ->not->toContain('mod1=')->not->toContain('malevich-target-');
});

it('converts only lowercase boolean modifier literals and preserves other strings', function (string $argument, string $expected) {
    expect($this->render('<x-target-props icon:trailing.mod1.mod2['.$argument.']="heart" />'))
        ->toContain('<b>heart</b>', '&quot;mod1&quot;:true', '&quot;mod2&quot;:'.$expected)
        ->not->toContain('malevich-target-');
})->with([
    'true' => ['true', 'true'],
    'false' => ['false', 'false'],
    'text' => ['value', '&quot;value&quot;'],
    'number' => ['24', '&quot;24&quot;'],
    'empty' => ['', 'null'],
    'case sensitive' => ['True', '&quot;True&quot;'],
]);

it('preserves false in bound and repeated modifiers', function () {
    expect($this->render('<x-target-props :icon:trailing.mod2[true].mod2[false]="$icon" />', ['icon' => 'heart']))
        ->toContain('<b>heart</b>', '&quot;mod2&quot;:false');
});

it('keeps bound modifier values as data and escapes them', function () {
    expect($this->render('<x-target-props :icon:trailing.mod1.mod2[value]="$icon" />', ['icon' => '<script>alert(1)</script>']))
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;', '&quot;mod2&quot;:&quot;value&quot;')
        ->not->toContain('<script>');
});

it('gives explicit API choices precedence over targeted values and preserves array syntax', function () {
    $bag = new ComponentAttributeBag(['size' => 'xs', 'icon:size' => 'xl']);
    Malevich::recipe($bag)->option('size', 'icon', ['xs' => 'small', 'xl' => 'large']);
    $icon = new Element($bag, 'icon', ['size' => ['icon' => 'xs']]);

    expect($icon->toClasses())->toBe('large')
        ->and($icon->size('xs')->toClasses())->toBe('small');
});

it('preserves unrelated namespaces and quoted attribute contents', function () {
    expect($this->render('<x-target-props icon:size="xl" wire:click="save" x-on:click="open = true" title="icon:trailing.mod[value]" />'))
        ->toContain('wire:click="save"', 'x-on:click="open = true"', 'title="icon:trailing.mod[value]"');
});

it('respects strict mode and identifies the targeted option in debug output', function () {
    Malevich::debug();
    expect($this->render('<x-target-props icon:size="xl" />'))->toContain('from icon:size');

    Malevich::strict();
    expect(fn () => $this->render('<x-target-props icon:size="typo" />'))->toThrow(ViewException::class, 'typo');
});

it('uses targeted classes and attributes with named slots and preserves their precedence', function () {
    expect($this->render('<x-target-props icon:class="target-class" icon:title="target title"><x-slot:icon class="slot-class" title="slot title">Icon</x-slot:icon></x-target-props>'))
        ->toContain('slot title')
        ->not->toContain('title="target title"');
});

it('keeps generated root data attributes global', function () {
    config(['malevich.data_attributes' => true]);
    expect($this->render('<x-target-props size="xs" icon:size="xl" />'))
        ->toContain('data-size="xs"', 'icon-xl large-icon')
        ->not->toContain('data-size="xl"');
});

it('uses slot options before targeted and global options including compounds', function () {
    expect($this->render('<x-target-props size="xs" icon:size="xs"><x-slot:icon size="xl">Icon</x-slot:icon></x-target-props>'))
        ->toContain('<button class="root-xs">', '<i class="icon-xl large-icon">')
        ->not->toContain('size="xl"')->not->toContain('icon:size=');
});

it('supports bound slot options and reports their source', function () {
    Malevich::debug();
    expect($this->render('<x-target-props><x-slot:icon :size="$size">Icon</x-slot:icon></x-target-props>', ['size' => 'xl']))
        ->toContain('icon-xl large-icon', 'from slot');
});

it('validates slot option values in strict mode', function () {
    Malevich::strict();
    expect(fn () => $this->render('<x-target-props><x-slot:icon size="typo">Icon</x-slot:icon></x-target-props>'))
        ->toThrow(ViewException::class, 'typo');
});

it('keeps explicit choices first and treats false slot values as actual choices', function () {
    $bag = new ComponentAttributeBag(['icon:active' => true]);
    Malevich::recipe($bag)->option('active', 'icon', ['true' => 'on', 'false' => 'off']);
    $icon = (new Element($bag, 'icon', ['active' => true]))->slot(new ComponentAttributeBag(['active' => false]));

    expect($icon->toClasses())->toBe('off')
        ->and($icon->active(true)->toClasses())->toBe('on');
});

it('recognizes kebab-case slot options and falls back when the slot value is null', function () {
    $bag = new ComponentAttributeBag(['icon:iconOnly' => true]);
    Malevich::recipe($bag)->option('iconOnly', 'icon', ['true' => 'square', 'false' => 'wide']);
    $icon = new Element($bag, 'icon');

    expect($icon->slot(new ComponentAttributeBag(['icon-only' => false]))->toClasses())->toBe('wide')
        ->and($icon->slot(new ComponentAttributeBag(['icon-only' => null]))->toClasses())->toBe('square');
});

it('supports targeted false values without falling back to true', function () {
    $bag = new ComponentAttributeBag(['icon:active' => false]);
    Malevich::recipe($bag)->option('active', 'icon', ['true' => 'on', 'false' => 'off']);

    expect((new Element($bag, 'icon', ['active' => true]))->toClasses())->toBe('off');
});

it('prefers the exact option name within a source and aliases within the usual source order', function () {
    $bag = new ComponentAttributeBag([
        'font-size' => 'plain-alias',
        'icon:font-size' => 'target-alias',
    ]);
    $classes = [
        'plain-alias' => 'plain',
        'target-alias' => 'target',
        'exact' => 'exact',
        'scope' => 'scope',
        'slot' => 'slot',
        'explicit' => 'explicit',
    ];
    Malevich::recipe($bag)->option('fontSize', $classes)->option('fontSize', 'icon', $classes);

    $icon = new Element($bag, 'icon', ['fontSize' => 'scope']);
    $slot = new ComponentAttributeBag(['font-size' => 'slot']);

    expect((new Element($bag))->toHtml())->toBe('class="plain"')
        ->and((new Element($bag, scope: ['fontSize' => 'scope']))->toClasses())->toBe('scope')
        ->and($icon->toClasses())->toBe('target')
        ->and($icon->slot($slot)->toHtml())->toBe('class="slot"')
        ->and($icon->slot($slot)->option('fontSize', 'explicit')->toClasses())->toBe('explicit');

    $bag->setAttributes($bag->getAttributes() + ['fontSize' => 'exact', 'icon:fontSize' => 'exact']);
    $slot->setAttributes($slot->getAttributes() + ['fontSize' => 'exact']);

    expect((new Element($bag))->toClasses())->toBe('exact')
        ->and((new Element($bag, 'icon'))->toClasses())->toBe('exact')
        ->and((new Element($bag, 'icon'))->slot($slot)->toClasses())->toBe('exact');
});

it('refreshes the ordered target index when the input changes and reads current values', function () {
    $bag = new ComponentAttributeBag(['icon:label.first' => 'first', 'icon:label.last' => 'last']);
    Malevich::recipe($bag)->base('icon', 'icon');

    $icon = new Element($bag, 'icon');
    expect($icon->modifiers('label'))->toBe(['last' => true])
        ->and($icon->toHtml())->toBe('class="icon" label="last"');

    $bag->setAttributes(['icon:label.first' => 'old', 'icon:label.last' => 'current']);
    expect((new Element($bag, 'icon'))->toHtml())->toBe('class="icon" label="current"');

    $bag->setAttributes(['icon:label.last' => 'last', 'icon:label.first' => 'first']);
    expect((new Element($bag, 'icon'))->modifiers('label'))->toBe(['first' => true]);

    $bag->setAttributes(['unrelated:label' => 'other', 'icon:title.new' => 'new']);
    expect((new Element($bag, 'icon'))->toHtml())->toBe('class="icon" title="new"')
        ->and((new Element($bag))->toHtml())->toBe('unrelated:label="other"');
});

it('accepts modifiers without brackets and valueless targeted flags', function () {
    expect($this->render('<x-target-props icon:trailing.rounded icon:class="custom-icon" />'))
        ->toContain('custom-icon', '&quot;rounded&quot;:true', 'trailing="trailing"');
});
