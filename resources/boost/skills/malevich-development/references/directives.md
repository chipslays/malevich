# Options and conditions

## Map one choice

Use the application's configured shortcuts. `@size` reads `size`. For a local choice such as `scale` use `@option('scale', ...)` or `@option('scale', 'control', ...)`. A map consumes its option's attribute on every rendered target.

- Declare a prop for a default, a value used in markup or a compound-only input that Blade should consume. A map can read a raw tag attribute without a prop.
- Keys are case-sensitive. Backed enums use their values, unit enums use case names, numbers and `Stringable` values use their string representation.
- Use `'true'` and `'false'` for boolean keys. A bare attribute means true. Bind a boolean with `:invalid="$hasError"`. A boolean prop default also converts the exact strings `"true"` and `"false"` in the template.
- A value accepts a string, a list or a conditional array such as `['inline-flex', 'animate-pulse' => $busy]`. Use `[]` for a supported choice with no additional classes. A `'*'` entry applies even when the choice is unset.
- Repeating `@base` adds classes. A later ordinary option map for the same option and target replaces its previous map. Ordinary `@cases` entries add to the map.

For server validation, keep both appearances in one map.

```blade
@props(['invalid' => false])

@base('rounded border')

@option('invalid', [
    'true' => 'border-red-500 focus-visible:outline-red-600',
    'false' => 'border-zinc-300 focus-visible:outline-sky-600',
])

<input @attributes(merge: ['type' => 'text'])>
```

## Coordinate several parts

A case can contain a string, a list or a conditional class array for the implicit target. For named parts, nest the classes under each target. Comma-separated keys share classes while preserving separate caller overrides.

The following blocks belong to the same button. Declare `variant` and `busy` as props because conditions alone leave their raw attributes in the bag.

```blade
@props([
    'size' => 'md',
    'variant' => 'outline',
    'color' => 'info',
    'busy' => false,
])

@cases('size', [
    'sm' => [
        'button' => 'h-8 gap-1',
        'leading,trailing' => 'size-3',
    ],
    'md' => [
        'button' => 'h-10 gap-2',
        'leading,trailing' => 'size-4',
    ],
])
```

Use `when:` when multiple cases share a condition. This palette applies to two treatments of the button.

```blade
@cases('color', [
    'info' => [
        'button' => 'text-sky-800 hover:bg-sky-50',
    ],
    'danger' => [
        'button' => 'text-red-800 hover:bg-red-50',
    ],
], when: [
    'variant' => ['outline', 'ghost'],
])
```

Conditional cases add classes alongside compounds. An empty `when: []` behaves like ordinary cases. A condition on the case option itself narrows the allowed keys. A `'*'` case uses the shared conditions alone.

## Express an intersection

All conditions must match. A list within one condition accepts any listed value. Each target resolves its own choices, including slot and scoped overrides.

```blade
@compound('button', [
    'variant' => 'outline',
    'size' => 'sm',
], 'ring-1')

@compound(['busy' => true], targets: [
    'button' => 'cursor-wait',
    'leading,trailing' => 'opacity-50',
])
```

A flag such as `busy` can be a plain prop. If a condition lists every supported size, drop that condition. When both flag states have distinct styles, use a boolean map.

## Diagnose an unknown value

With `MALEVICH_STRICT=true`, an unknown choice for a declared map throws `Malevich\Exceptions\UnknownValueException`. Check the target, exact spelling and effective default. Values known on another target or in compound conditions count as known. Unset values, catch-all-only maps and one-sided boolean maps are supported.

Conditional cases declare their case option. Compound-only inputs have no map to validate. Validate public input separately when its domain matters beyond styling.
