# Targets, slots and attributes

## Choose the owner

- `@attributes` renders the configured `default_target` with the component's ordinary caller attributes. Repeating it on several elements can duplicate `id` and event handlers.
- For a named root use `<section @attributes('panel', slot: $attributes)>`. The supplied bag wins on duplicate keys, including `class`. A scoped `panel:id` can fill a missing `id`. Prefer one public spelling for each input.
- Declare each target with `@base`, an option map, `@cases` or `@compound` so Malevich routes its namespace away from the root. Leave integration namespaces such as `wire:click` and `x-on:click` available.
- For caller-supplied content, keep settings on its slot. `@attributes('heading')` picks up `<x-slot:heading class="underline">` automatically. Attach a differently named slot with `slot: $title` or ignore slot input with `slot: false`.
- For internal markup use `marker:size="lg"`, `:marker:size="$size"` or `marker:class="opacity-70"`. A scoped input configures the part. Template logic still determines whether it exists.

## Resolve conflicting inputs

For each option on each target, take the first non-null value. A boolean `false` counts.

1. Explicit fluent choice.
2. Attached slot or bag option.
3. Scoped `target:option`.
4. Same-named template variable, typically from `@props`.
5. Raw component attribute.

For example, `size="sm" heading:size="lg"` changes only the heading to large. A heading slot with `size="sm"` takes precedence there. Target arrays such as `:size="['panel' => 'lg', 'heading' => 'sm']"` use the declared names. Use the configured `default_target` key for the implicit target.

Slot attributes also win over scoped attributes with the same key. The winning caller class joins the resolved styles. Both caller class values do not accumulate.

## Emit valid markup

- `merge: ['type' => 'button']` sets a default that a caller can change. `override: ['aria-busy' => $busy ? 'true' : null]` enforces a value while busy. For overrides, `null` preserves the caller value, `false` removes the attribute and `true` emits a boolean attribute. Use strings for ARIA values. Overriding `class` throws.
- Class order is base, element-local classes, option maps in declaration order, matching compounds and conditional cases, merged classes, then caller classes. Exact duplicates keep their first position. Empty class attributes disappear.
- Prefer `@base` for shared styles. A plain HTML tag also supports one local `class="flex {{ $extra }}"` or `@attributes(class: $classes)`. Use the latter for computed strings that need more than escaped echoes. Avoid a second renderer such as `@class`, `{{ $attributes }}` or `$attributes->class(...)`.
- On a nested component tag use `@base` for local classes. A literal `class` there is input to the child. Prefer single quotes inside `@attributes(...)` and check that the child renders the bag.
- `@styled('marker')` checks the final class string, including caller and merged classes. Pass the same slot and merge inputs to the check and renderer. Keep classes for a conditional part inside its cases or compounds. Use `@if` for visibility driven by a separate fact.

## Read scoped values and modifiers

For `text:value.uppercase.limit[24]="Payment reference"` use a literal prop declaration and read the modifier metadata separately.

```blade
@props(['textValue' => ''])

@php($settings = $attributes->for('text')->modifiers('value'))
```

`text:value` wins over `text-value` and `textValue`. Here `$settings['uppercase']` is true and `$settings['limit']` is the string `'24'`. Empty brackets yield null. Repeated modifiers use the last value. Validate arguments and implement the requested transformation in the component. Bind only the value with `:text:value.limit[24]="$label"`.

## Resolve attributes from PHP

Use directives in markup for access to shared props and automatic slot resolution. Fluent methods start on the original attribute bag and return immutable builders. Supply template values and slots explicitly when needed.

```blade
@php
    $headingAttrs = $attributes->for('heading')
        ->slot($heading)
        ->merge(['id' => 'section-heading']);
@endphp
```

- Start with `for`, `use`, `option`, `classesFor` or a configured option shortcut. Call `toClasses()`, `toAttributeBag()` or `toHtml()` for the result. Calling native `only` or `except` on the original bag first loses the link to the declarations. Resolve first, then filter.
- Explicit `->size($size)` beats slot and scoped choices. To retain template fallback and overrides in PHP, use `\Malevich\Malevich::attributes($attributes, get_defined_vars(), target: 'heading')`.
- With `attribute_bag_macros` disabled, use directives or `(new \Malevich\Element($attributes))->for('heading')`.
