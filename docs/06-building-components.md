# Building components

This chapter shows how to pass resolved attributes to other Blade components and share class maps across templates.

## Components on top of components

`@attributes` works on component tags too. Everything it would print on an HTML tag - classes, the user's attributes, `merge:` - is handed to that component as its `$attributes`:

```blade
{{-- resources/views/components/alert.blade.php --}}
@base('flex gap-3 rounded-xl border p-4')
@base('icon', 'size-4 shrink-0')

<div @attributes>
    <x-heroicon-o-information-circle @attributes('icon') />
    {{ $slot }}
</div>
```

```html
<div class="flex gap-3 rounded-xl border p-4">
    <svg class="size-4 shrink-0" ...>...</svg>
    ...
</div>
```

- The child component must print its `$attributes` (`<svg {{ $attributes }}>`, or `@attributes` if it is a Malevich component). Otherwise the classes have nowhere to go.
- Use **single quotes** inside the arguments: `@attributes(merge: ['type' => 'submit'])`.
- For always-on classes of such an element use `@base('icon', '...')`. A `class="..."` on a component tag goes to the child the usual Blade way and doesn't work like `@base`.

## Sharing styles between components

Class maps are plain Blade, so you can move them into a partial and `@include` it:

```blade
{{-- resources/views/styles/sizes.blade.php --}}
@size([
    'sm' => 'h-8 px-3 text-sm',
    'md' => 'h-10 px-4',
    'lg' => 'h-12 px-6 text-lg',
])
```

```blade
{{-- button.blade.php, input.blade.php, select.blade.php --}}
@props(['size' => 'md'])

@include('styles.sizes')

<button @attributes>{{ $slot }}</button>
```

Now buttons, inputs and selects always have the same heights.

> [!TIP]
> Keep partials outside `resources/views/components`, otherwise Laravel treats them as components too (`<x-partials.sizes>`).

---

Next: [Tailwind](07-tailwind.md)
