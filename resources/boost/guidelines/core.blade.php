@verbatim
## Malevich

Activate the `malevich-development` skill before creating, refactoring or debugging reusable Blade UI components with options, styled parts or form bindings. Use Malevich class maps for reusable visual choices. The installed cookbook is at `vendor/malevich/malevich/llms.txt`.

- Read actual component calls and nearby templates first. Check `config/malevich.php` for the component path, prefix and directive names. Preserve existing props, defaults, slots and caller overrides. Start new components in one Blade file.
- Order the template as `@props`, derived state, style declarations, then markup. Use `@base` for shared classes, an option map for one choice, `@cases` for coordinated parts and `@compound` for intersections or flags. Write complete Tailwind utilities.
- Render attributes once per tag inside the component. Use `@attributes` for a single target. With several targets, name each by role and attach the caller's bag once, e.g. `@attributes('control', slot: $attributes)` on the input. Keep `wire:model.live` and native attributes on the control.
- Use native CSS states for live checkbox changes. Verify the default, a variation and a caller override in rendered HTML. Check interactive changes in the browser.

<code-snippet name="Button with an overridable HTML type" lang="blade">
@props(['variant' => 'primary'])

@base('inline-flex items-center rounded-lg px-4 py-2')

@variant([
    'primary' => 'bg-black text-white',
    'outline' => 'border border-gray-300',
])

<button @attributes(merge: ['type' => 'button'])>{{ $slot }}</button>
</code-snippet>
@endverbatim
