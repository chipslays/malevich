# Forms, client state and verification

## Keep the control in charge

For a wrapped input, put ordinary attributes on the native control. Preserve `name`, `id`, `aria-*`, `wire:model.live` and other bindings. An allowlist containing only `wire:model` drops modified bindings. Give the wrapper a separate target for layout overrides.

A mapped `size` consumes the caller's `size` attribute everywhere. If the browser needs `size="20"`, name the visual option `scale` and use `@option('scale', ...)`. Test both attributes in the same call.

## Live checkbox example

For `<x-switch name="alerts" wire:model.live="alerts" label:class="mt-2">Alerts</x-switch>` the label owns the layout, the input receives the binding and CSS follows the current checked state.

```blade
@base('label', 'relative inline-flex items-center gap-2')
@base('control', 'peer sr-only')
@base('track', [
    'h-6 w-11 rounded-full',
    'bg-zinc-300 peer-checked:bg-sky-700',
    'peer-focus-visible:outline peer-disabled:opacity-60',
])
@base('thumb', [
    'pointer-events-none absolute start-1 size-4 rounded-full bg-white',
    'transition-transform peer-checked:translate-x-5',
])

<label @attributes('label')>
    <input @attributes('control', slot: $attributes, override: ['type' => 'checkbox'])>
    <span @attributes('track', merge: ['aria-hidden' => 'true'])></span>
    <span @attributes('thumb', merge: ['aria-hidden' => 'true'])></span>
    {{ $slot }}
</label>
```

Keep the checkbox first and both `peer-checked:` targets as following siblings under the same parent. Nesting the thumb in the track breaks that selector. Forward native `checked` and `disabled` or set them from props for the initial render. Avoid a second `variant="on"` state. Verify label clicks, keyboard toggling, focus and disabled behavior.

## Other state changes

- Blade maps run on the server. Bind props for Livewire rerenders. For immediate client updates, use native CSS or the application's JavaScript conventions.
- For a browser-owned choice, declare literal utilities such as `data-[tone=danger]:bg-red-100` and change `data-tone`, for example with Alpine's `x-bind:data-tone="tone"`.
- With `data_attributes` enabled, automatic hooks such as `data-variant` appear only on the configured default target. True produces a presence attribute, false and null are omitted. Explicit attributes win. On a named root add needed hooks through `merge:` or `override:`.
- For client code that needs complete classes, prepare a map after declarations with `$attributes->size($size)->classesFor('variant', ['info', 'danger'])`. Encode it with `Js::from`. Each entry already includes base, matching conditions and caller classes. Assign the class list once and verify that leaving a state removes its styles.

## Check the rendered elements

```php
$this->blade('<x-button variant="outline" type="submit">Save</x-button>')
    ->assertSeeClasses('inline-flex border border-gray-300')
    ->assertDontSeeClasses('bg-black')
    ->assertSee('type="submit"', false);
```

Use the actual component's classes in the test. Class assertions on Blade views, test components and responses match all requested tokens on one element in any order. Pest also supports `expect($html)->toHaveClasses(['inline-flex', 'border'])`. Query the actual target when a sibling could satisfy the assertion.

- Compare a default call with an explicit choice and a combination. Check that changing dimensions preserves treatment and a scoped override leaves siblings alone.
- Verify that ordinary attributes reach their owner once, option names do not leak and omitted parts leave no empty markup.
- For native or client state, check the DOM relationship required by the selector. Toggle both ways in a browser and inspect the computed style on the affected element.

## Troubleshoot

- For missing classes check declaration order, defaults, exact keys, target names and slot precedence. Use `MALEVICH_STRICT=true` in tests for unknown choices. Locally, `MALEVICH_DEBUG=true` adds comments showing sources, fragments and merging decisions.
- If classes are in HTML but lack styles, check that the CSS build scans the component directory. With `merge_classes` set to `auto` a supported installed Tailwind merger can resolve conflicting utilities. Deduplication alone keeps both `px-4` and `px-8`.
- Installation works with defaults. `php artisan malevich:install` optionally publishes config and updates Tailwind IntelliSense. Use `--no-vscode` to skip editor settings. After changing directives or upgrading the package, refresh cached configuration if used and run `php artisan view:clear`.
