# Configuration

Malevich works without any configuration. Publish the config when you want to change something:

```bash
php artisan vendor:publish --tag malevich:config
```

> [!NOTE]
> Blade compiles views once and caches them. After changing `config/malevich.php`, run `php artisan view:clear`.

## All settings

| Key | Default | What it does |
|---|---|---|
| `path` | `resource_path('views/components')` | Directory where `make:malevich` creates anonymous Blade components. |
| `prefix` | `null` | Optional namespace for the templates in `path`. |
| `options` | `['variant', 'size', 'color']` | Options with a directive of their own: `@variant`, `@size`, ... [Add yours](#your-own-options). |
| `directives` | `attributes`, `base`, `option`, `compound`, `cases`, `styled` | Names of the core Blade directives. See [Renaming directives](#renaming-directives). |
| `attribute_bag_macros` | `true` | Register Malevich's methods on Blade's `$attributes`. See [Attribute bag macros](#attribute-bag-macros). |
| `default_target` | `'default'` | The name of the main element in per-element arrays and `@cases`. |
| `data_attributes` | `false` | Put `data-component`, `data-variant`, ... on the main element. See [Data attributes](08-javascript.md#data-attributes). |
| `merge_classes` | `'auto'` | `'auto'`: use tailwind-merge when it's installed. `false`: only remove duplicates. See [Class conflicts](07-tailwind.md#class-conflicts). |
| `strict` | `env('MALEVICH_STRICT', false)` | Throw on unknown option values. See [Strict mode](10-debugging.md#strict-mode). |
| `debug` | `env('MALEVICH_DEBUG', false)` | An HTML comment explaining every element. See [Debug mode](10-debugging.md#debug-mode). |

## Application components

Set `path` and `prefix` to create namespaced Blade components in a custom directory.

```php
// config/malevich.php
'path' => resource_path('views/ui'),
'prefix' => 'ui',
```

Running `php artisan make:malevich forms/input` then writes `resources/views/ui/forms/input.blade.php`, which Blade resolves as `<x-ui::forms.input>`. Laravel still resolves the ordinary component tags for files in `resources/views/components`.

## Your own options

`@option('radius', [...])` works in any component without configuration. If an option shows up in many components, give it a short directive of its own:

```php
// config/malevich.php
'options' => ['variant', 'size', 'color', 'radius'],
```

Now `@radius` works exactly like `@variant`:

```blade
@props(['radius' => 'md'])

@radius([
    'md' => 'rounded-md',
    'full' => 'rounded-full',
])
```

With `attribute_bag_macros` enabled, you also get `$attributes->radius('full')` in the [`$attributes` API](14-attributes-api.md).

Malevich checks every name on boot and throws a clear error when a name:

- is a built-in Blade directive (`if`, `class`, `props`, ...);
- is already a directive of your app or another package;
- is already one of Malevich's own directive names;
- is already a method of `$attributes` (`merge`, `get`, `only`, ...);
- has anything but letters, digits and `_`.

## Renaming directives

Use `directives` to rename core directives by role. For example, set `'option' => 'malevichOption'` if another package registers `@option`. Declare options with `@malevichOption(...)` in your templates. The PHP macro keeps the name `$attributes->option(...)`.

```php
// config/malevich.php
'directives' => [
    'attributes' => 'attributes',   // <button @attributes>
    'base' => 'base',               // @base('...')
    'option' => 'option',           // @option('radius', [...])
    'compound' => 'compound',       // @compound([...], '...')
    'cases' => 'cases',             // @cases('variant', [...])
    'styled' => 'styled',           // @styled('glow') ... @endstyled
],
```

- `@styled` is closed with `@end` + its name: rename it to `present` and you write `@present(...) ... @endpresent`.
- The editor autocomplete written by `malevich:install` follows the new names.
- Run `php artisan view:clear` after renaming.

## Attribute bag macros

Blade's `$attributes` uses Laravel's shared `ComponentAttributeBag` class. Malevich registers `for()`, `use()`, `option()`, `classesFor()`, and one macro for each name in `options` on that class.

| If the conflict is with… | Update |
|---|---|
| A core Blade directive, such as `@option` | Rename its role in `directives`. |
| The `@size` Blade directive or `$attributes->size()` | Remove `size` from `options` and declare it with `@option('size', [...])` to keep the `size` prop. Change Malevich calls to `$attributes->option('size', 'lg')`. To rename the option itself, replace `size` with `scale` in the config, declarations, and component calls. |
| A fixed Malevich macro, such as `$attributes->for()` | Set `attribute_bag_macros` to `false` and call `for()` on a `Malevich\Element`. |

For example, if the application has its own `size()` macro, you can drop only the Malevich `size()` shortcut by setting `'options' => ['variant', 'color']` and updating the component:

```blade
@props(['size' => 'lg'])
@option('size', ['sm' => 'text-sm', 'lg' => 'text-lg'])

<button {{ $attributes->option('size', $size) }}>{{ $slot }}</button>
```

Callers can still write `<x-button size="lg">Save</x-button>`.

Set `'attribute_bag_macros' => false` to skip **all** Malevich macros on `$attributes`. This also lets you keep the `@size` directive and `size` prop if just the macro name is taken. In templates, use `@attributes` or [start the fluent chain from `Element`](14-attributes-api.md#using-element-without-macros).

---

Next: [The `$attributes` API](14-attributes-api.md)
