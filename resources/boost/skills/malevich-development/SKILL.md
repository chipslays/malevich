---
name: malevich-development
description: Build, refactor, test and debug reusable Laravel Blade components with Malevich. Use for UI kit buttons, inputs, switches and cards, variant or size maps, conditional classes, slots, scoped attributes, Livewire form bindings and problems with @attributes, @cases or @compound.
---

# Malevich development

## Start with the calls

1. Read the component's usages, tests and a nearby component. For a new component, sketch the default call, a real variation and the most demanding caller override. Keep the public API those calls need. Preserve existing behavior during conversions.
2. Check `config/malevich.php` if published, the registered component path and prefix, directive names, CSS conventions and Tailwind version. Use the installed package's `llms.txt` for detailed contracts, normally `vendor/malevich/malevich/llms.txt` in an app.
3. Identify which element receives ordinary caller attributes, which parts need independent overrides and who owns each state. A Blade prop selects server-rendered classes. CSS follows native states such as `checked`. Use the app's client tools for browser-owned state.

## Write the component

Start with one Blade file. Put `@props` first, compute derived state once, then include shared maps and declare styles before `@styled` or `@attributes` reads them. Use four spaces, one entry per line in multi-entry maps, trailing commas and complete utility names. See [component structure and conversion](references/rules.md) for scaffolding, extraction and shared styles.

| Behavior | Declaration |
| --- | --- |
| Always present | `@base` |
| One choice selects classes | `@variant`, `@size`, `@color` or `@option('scale', ...)` |
| Both server-side boolean states have styles | `@option('invalid', ['true' => ..., 'false' => ...])` |
| One choice styles one part | `@size('icon', ...)` |
| One choice coordinates parts | `@cases('size', ...)` |
| Several cases share a condition | `@cases('color', ..., when: ['variant' => ['outline', 'ghost']])` |
| One combination or a flag | `@compound` |
| Presence depends on resolved classes | `@styled('marker') ... @endstyled` |
| Presence depends on data or supplied content | Blade `@if` or `@isset` |

Give each option one job. Keep size, treatment and palette independent when callers vary them independently. Match defaults to supported keys, using `[]` for an intentionally unstyled value. Blade reserves `@case` for `@switch`. See [options and conditions](references/directives.md) for conditional maps, compounds and strict mode.

## Route attributes to the right element

Use `@attributes` on a single target. For multiple styled parts, name every target by role, including the root. Attach `slot: $attributes` once where ordinary caller attributes belong. On a wrapped input this is the control. Use `merge:` for defaults and `override:` for enforced attributes. Keep one attribute renderer per tag.

This call requests a small panel with a large heading. The caller supplies the heading content and its settings together.

```blade
<x-panel id="billing" size="sm">
    <x-slot:heading size="lg">Billing</x-slot:heading>
    Next payment is due Friday.
</x-panel>
```

```blade
@props(['size' => 'sm'])

@base('panel', 'rounded-lg border')
@base('heading', 'font-semibold')

@cases('size', [
    'sm' => [
        'panel' => 'p-3',
        'heading' => 'text-base',
    ],
    'lg' => [
        'panel' => 'p-6',
        'heading' => 'text-xl',
    ],
])

<section @attributes('panel', slot: $attributes)>
    @isset($heading)
        <h2 @attributes('heading')>{{ $heading }}</h2>
    @endisset

    {{ $slot }}
</section>
```

Expect `id="billing"` and `p-3` on the section, `text-xl` on the heading and no leaked `size` attribute. For an internal part without caller content, accept scoped input such as `marker:class="opacity-70"`. See [targets and attributes](references/ui-and-targets.md) for precedence, modifiers and the fluent API.

## Handle form controls

Forward the full caller bag to the native control so bindings such as `wire:model.live` survive. A mapped option consumes that attribute on all targets. Use a visual option such as `scale` when native `size` must pass through. For a live switch, place the checkbox before its track and thumb as siblings so both can use `peer-checked:`. See [forms and verification](references/workflow.md) for a working switch, client state and render tests.

## Verify the result

Render the default, an explicit choice, a combination and an override or omitted part. Use `assertSeeClasses` and `assertDontSeeClasses` for class sets. Inspect the specific element for attribute ownership, duplicate attributes and unaffected siblings. Exercise interactive transitions in the browser.
