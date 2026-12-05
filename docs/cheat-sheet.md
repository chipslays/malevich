# Cheat sheet

For component design, file layout, and complete recipes, see the [Malevich cookbook](../llms.txt).

## Save button with named targets

```blade
{{-- resources/views/components/save-action.blade.php --}}
@props([
    'variant' => 'solid',
    'size' => 'md',
    'loading' => false,
])

@base('button', [
    'relative inline-flex items-center rounded-md border',
    'font-medium',
    'focus-visible:outline-2 disabled:opacity-60',
])
@base('label', 'truncate')
@base('indicator', [
    'absolute end-3 rounded-full border-2 border-current border-r-transparent',
    'motion-safe:animate-spin',
])

@cases('variant', [
    'solid' => [
        'button' => [
            'border-transparent bg-zinc-900 text-white',
            'hover:bg-zinc-800',
            'dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-white',
        ],
    ],
    'outline' => [
        'button' => [
            'border-zinc-300 text-zinc-900 hover:bg-zinc-100',
            'dark:border-zinc-700 dark:text-white dark:hover:bg-zinc-800',
        ],
    ],
])

@cases('size', [
    'sm' => [
        'button' => 'h-8 ps-3 pe-8',
        'label' => 'text-xs',
        'indicator' => 'size-3',
    ],
    'md' => [
        'button' => 'h-10 ps-4 pe-9',
        'label' => 'text-sm',
        'indicator' => 'size-4',
    ],
])

@compound('button', [
    'variant' => 'outline',
    'size' => 'md',
], 'shadow-sm')

<button
    @attributes(
        'button',
        slot: $attributes,
        merge: ['type' => 'button'],
        override: [
            'aria-busy' => $loading ? 'true' : null,
            'disabled' => $loading ? true : null,
        ],
    )
>
    <span @attributes('label')>{{ $label ?? $slot }}</span>

    @if ($loading)
        <span @attributes('indicator', merge: ['aria-hidden' => 'true'])></span>
    @endif
</button>
```

```blade
<x-save-action type="submit" :loading="$saving" class="mt-4">
    Save changes
</x-save-action>

<x-save-action variant="outline" size="sm">
    <x-slot:label size="md" class="tracking-wide">
        Save draft
    </x-slot:label>
</x-save-action>

<x-save-action loading indicator:class="opacity-70">Save changes</x-save-action>
```

- Declare props and styles before markup. Option defaults come from `@props`. Use full, literal class names so Tailwind can discover them.
- Name each target in a multi-target component. Here `slot: $attributes` explicitly gives the named `button` target the caller's ordinary attributes. `label` receives its matching slot automatically and resolves its own `size`.
- The button reserves space for the indicator at each size. `@if ($loading)` controls whether it renders. Use `@styled` for decorative parts whose presence depends on the resolved classes, and declare their classes in the rules that activate them.
- Keep one readable component in a single file. Group related subcomponents around `index.blade.php` and keep shared partials with their area, such as `resources/views/partials/form/control-sizes.blade.php` for form controls.

## Directives and attribute forms

| Use | Syntax |
| --- | --- |
| Base classes | `@base(classes)` or `@base('label', classes)` |
| One option | `@variant(map)`, `@size(map)`, `@color(map)`, `@option('radius', map)` |
| One option on a named target | `@size('label', map)` |
| One option across targets | `@cases('size', [value => [target => classes]])` |
| Cases with extra conditions | `@cases('color', map, when: ['variant' => ['outline', 'ghost']])` |
| Several conditions or a flag | `@compound(conditions, classes)` or `@compound('label', conditions, classes)` |
| One condition set across targets | `@compound(conditions, targets: ['leading,trailing' => 'size-4'])` |
| Render only if styled | `@styled('indicator') … @endstyled` |
| Render a single-target component | `<button @attributes>` |
| Set defaults | `@attributes(merge: ['type' => 'button'])` |
| Enforce an attribute | `@attributes(override: ['aria-busy' => $loading ? 'true' : null])` |
| Add element-local classes | `@attributes(class: $classes)` |
| Attach a differently named slot | `@attributes('heading', slot: $title)` |
| Ignore the matching slot | `@attributes('heading', slot: false)` |
| Forward resolved attributes to a child | `<x-icon @attributes('icon') />` |

All compound conditions must match. A list within a condition accepts any of its values. Boolean maps use `'true'` and `'false'` keys. `merge:` lets the caller win. In `override:`, `null` skips the override, `false` removes an attribute, and `class` is invalid. Use only one attribute renderer per tag.

Class order is base → element-local class → option maps → matching compounds and conditional cases → merged class → caller class. Malevich deduplicates tokens. Resolving competing Tailwind utilities requires a class merger.

### Targeted choices and modifiers

```blade
<x-save-action label:size="sm">Save changes</x-save-action>

<x-save-action :size="['button' => 'md', 'label' => 'sm']">
    Save changes
</x-save-action>

<x-caption text:value.uppercase.limit[24]="Payment reference" />
<x-caption :text:value.uppercase[false].limit[]="$reference" />
```

Choices resolve in order from fluent choice → slot → targeted attribute → template prop → ordinary tag attribute. Use a matching slot for caller-supplied content and settings. The `text:value` input can map to a declared `textValue` prop. Read its settings with `$attributes->for('text')->modifiers('value')`. Bare modifiers are `true`, `[false]` is `false`, `[24]` is the string `'24'`, and `[]` is `null`.

## The `$attributes` API

```blade
@php
    $buttonAttrs = $attributes->use('button', [
        'variant' => $variant,
        'size' => $size,
    ])->slot($attributes)->merge(['type' => 'button']);
@endphp

<button {{ $buttonAttrs }}>{{ $slot }}</button>
```

Fluent methods need explicit prop values and slot attachment. The builder is immutable. Enter the Malevich API with `use()`, `for()`, `option()` or a configured option shortcut before native bag methods. Once you have an `Element`, its `merge()` and `override()` return another `Element`. Resolve before calling `only()` or `except()` if the filtered result needs generated classes. Use `toClasses()` for just the class string.

## In the browser (Alpine)

```php
// config/malevich.php
'data_attributes' => true,
```

Automatic data hooks are emitted on the configured default target. For a separately named target, expose the hooks it needs through `merge:` or `override:`.

```blade
{{-- Tailwind data-* variants: switch only the attribute --}}
@base([
    'data-[tone=danger]:bg-red-600',
    'data-[tone=info]:bg-blue-600',
])

<div
    x-data="{ tone: 'info' }"
    x-bind:data-tone="tone"
    @attributes
>{{ $slot }}</div>
```

For a complete class map in Alpine, resolve it on the server and serialize with `Js::from`. A list in the second argument limits which values appear in the result.

```blade
@php($classesByVariant = $attributes->size($size)->classesFor('variant', ['info', 'danger']))

<span
    x-data="{ variant: 'info', classes: {{ \Illuminate\Support\Js::from($classesByVariant) }} }"
    x-bind:class="classes[variant]"
>
    {{ $slot }}
</span>
```

## Configuration

```php
// config/malevich.php
'options' => ['variant', 'size', 'color', 'radius'],
'directives' => ['styled' => 'present'],
'components' => [
    'path' => resource_path('views/ui'),
    'prefix' => 'ui',
],
'merge_classes' => false,
'playground' => [
    'enabled' => true,
    'path' => 'malevich',
    'middleware' => ['web', 'auth'],
],
```

These settings add `@radius`, rename `@styled` to `@present` with `@endpresent`, and register tags like `<x-ui::save-action>`. With merging disabled, duplicate tokens are still removed.

```php
// AppServiceProvider::boot(): a call in code wins over the config
use Malevich\Malevich;

Malevich::strict(! app()->isProduction());
Malevich::debug(app()->isLocal());
Malevich::playground(app()->isLocal());
Malevich::mergeClassesUsing(fn (string $classes) => MyMerger::merge($classes));
```

## Commands

```bash
php artisan malevich:install                          # config + editor autocomplete
php artisan make:malevich button                      # new component
php artisan malevich:add button                       # copy the ready-made kit button
php artisan malevich:lint                             # find unknown values in all views
php artisan vendor:publish --tag malevich:config      # publish the config
php artisan vendor:publish --tag malevich:components  # publish the primitive
php artisan vendor:publish --tag malevich:theme       # theme tokens for kit components
php artisan view:clear                                # after config changes or upgrades
```

## Tools

| | |
|---|---|
| `/malevich` | the [component playground](09-playground.md) (local only) |
| `MALEVICH_DEBUG=true` | an HTML comment explaining every element |
| `MALEVICH_STRICT=true` | an exception on unknown values |
| `->assertSeeClasses('a b')` | test classes in any order |
| `expect($html)->toHaveClasses('a b')` | the same in Pest |
