# Component structure and conversion

## Decide what belongs together

- Follow the application's `path` and `prefix`. With the default path, `php artisan make:malevich forms/input` creates `resources/views/components/forms/input.blade.php`. With prefix `ui` the tag is `<x-ui::forms.input>`. Use the command for a new file when available. Remove unused generated props and empty maps.
- Keep a switch's control, track and thumb in one template. Add a wrapper only for layout or semantics. A request for several controls does not imply a new palette, component hierarchy or JavaScript API.
- Extract a child when its markup and behavior are reusable. To add `<x-form.field.label>` beside `<x-form.field>`, move `form/field.blade.php` to `form/field/index.blade.php` and add `form/field/label.blade.php`. Keep a single entry point and use the same prefix in the parent and callers.
- Keep coordination in the parent. Pass resolved attributes with `<x-form.field.label @attributes('label')>` and render the received bag in the child. Keep page-specific data and validation in the consuming view.

## Share a design decision

When several components intentionally share a scale, put its maps in a literal include outside anonymous component directories. Keep defaults in each consumer. Check the target names match the partial. This example uses the implicit target.

```blade
{{-- resources/views/partials/form/control-sizes.blade.php --}}
@size([
    'sm' => 'h-8 px-2 text-sm',
    'md' => 'h-10 px-4',
])
```

```blade
@props(['size' => 'md'])

@base('inline-flex items-center')
@include('partials.form.control-sizes')

<button @attributes(merge: ['type' => 'button'])>{{ $slot }}</button>
```

Keep coincidentally similar styles local. For a feature-specific include, follow the feature's view folder convention.

## Convert existing markup

1. Record the current tag, option names and keys, defaults, slots, forwarded bindings and HTML behavior. Render representative calls before editing. Adding a default `type="button"` to a submit button can change form behavior.
2. Move shared classes into `@base`. Move comparisons on a single option into its map. Group related parts in `@cases` and preserve exceptions with `@compound`. Keep server-derived facts such as `$iconOnly` in one place above the maps.
3. Replace the old attribute renderer on each affected tag. Preserve caller-overridable defaults with `merge:`. Keep existing public spellings for target overrides.
4. Compare the same calls after conversion, including a missing slot and an explicit caller class. Check the active classes and native attributes on each affected element.

## Format for review

Use blank lines between layout, appearance and state rules. Keep short class groups in a string. Split longer values into a list by purpose, keeping each interaction next to its base style. Give nested target maps their own block even for a single target. Break long tags into one attribute per line.

For a substantial public API, include a short usage example. Explain decisions such as preserving button width during loading. In long files, short section comments can separate props, state, styles and markup.
