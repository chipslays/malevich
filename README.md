<h1 align="center">Malevich ⬛</h1>

<p align="center">
  The Blade engine for building your own variant-driven components.
</p>

<p align="center">
  <a href="https://packagist.org/packages/malevich/malevich"><img src="https://img.shields.io/packagist/v/malevich/malevich" alt="Latest version"></a>
  <a href="https://packagist.org/packages/malevich/malevich"><img src="https://img.shields.io/packagist/php-v/malevich/malevich" alt="PHP version"></a>
  <a href="https://packagist.org/packages/malevich/malevich"><img src="https://img.shields.io/packagist/dt/malevich/malevich" alt="Downloads"></a>
  <a href="llms.txt"><img src="https://img.shields.io/badge/AI%20cookbook-llms.txt-18181b" alt="AI cookbook (llms.txt)"></a>
</p>

<p align="center">
  <a href="docs/README.md"><b>Documentation</b></a> |
  <a href="docs/01-getting-started.md">Getting started</a> |
  <a href="docs/examples.md">Examples</a> |
  <a href="docs/cheat-sheet.md">Cheat sheet</a> |
  <a href="docs/development.md">Development</a> |
  <a href="llms.txt">LLMs.txt</a>
</p>

---

You write **which classes belong to which option**. Malevich picks the right ones and puts them on your HTML. That's the whole idea.

```blade
{{-- resources/views/components/button.blade.php --}}
@props(['variant' => 'primary', 'size' => 'md'])

@base('inline-flex items-center rounded-lg font-medium')

@variant([
    'primary' => 'bg-black text-white',
    'outline' => 'border border-gray-300',
])

@size([
    'sm' => 'h-8 px-3 text-sm',
    'md' => 'h-10 px-4',
])

<button @attributes>{{ $slot }}</button>
```

```blade
<x-button variant="outline" size="sm" class="mt-4">Cancel</x-button>
```

```html
<button class="inline-flex items-center rounded-lg font-medium border border-gray-300 h-8 px-3 text-sm mt-4">Cancel</button>
```

No ternaries, no `$attributes->class([...])` chains, no JavaScript, no build step. Works with Tailwind or any other CSS.

## Installation

Malevich 3 supports Laravel 12 starting at 12.75 on PHP 8.2 or later, and Laravel 13 starting at 13.45 on PHP 8.3 or later.

| Package | Use it for |
| --- | --- |
| `malevich/malevich` 3.x | Blade directives, class variants, attribute resolution, and runtime diagnostics. |
| `malevich/components` 1.x | The separate UI library and its tools. Composer pulls in the core. |

This README describes the 3.x source. Use the command below once 3.x is available on Packagist. Until then, use the [local development setup](docs/development.md).

```bash
composer require 'malevich/malevich:3.*'
```

Optionally, publish the config and set up Tailwind autocomplete in VS Code:

```bash
php artisan malevich:install
```

To publish just the core configuration, run `php artisan vendor:publish --tag=malevich:config`. See the [configuration guide](docs/13-configuration.md) to add options, rename Blade directives, or disable attribute bag macros. Follow the [getting started guide](docs/01-getting-started.md) to create a Blade template in your application.

## What you get

- **Flat class maps** instead of nested conditions - [`@variant`, `@size`, `@color`, `@option`](docs/02-classes.md).
- **Combinations** - classes for "primary *and* large" with [`@compound`](docs/03-combinations.md).
- **Inner elements** - style the icon, the title, the spinner, and let users style them through [named slots](docs/05-inner-elements.md).
- **Debug mode** - an HTML comment that [explains every class](docs/10-debugging.md#debug-mode).
- **Strict mode** - typos like `variant="primay"` caught [while rendering](docs/10-debugging.md#strict-mode).
- **Test helpers** - `->assertSeeClasses('bg-red-600 text-white')` in [any order](docs/11-testing.md).
- **Tailwind-friendly** - [tailwind-merge](docs/07-tailwind.md#class-conflicts) picked up automatically, editor autocomplete, [Alpine](docs/08-javascript.md) support.

## Documentation

Start with [Getting started](docs/01-getting-started.md), then read on in order - each chapter builds on the previous one. The full table of contents is in [docs/README.md](docs/README.md).

## Development

From the core checkout, install dependencies and run the checks.

```bash
composer install
composer check
```

To try a core change against the component library, keep both checkouts side by side as `malevich/` and `components/`, then run `composer dev:link` from `components/`. PHP and Blade changes in `malevich/` are picked up on the next test run or Workbench reload. [Development guide](docs/development.md)

Run checks separately when working on a change.

```bash
composer lint      # fix code style (Pint)
composer analyse   # static analysis (PHPStan)
composer test      # tests (Pest)
composer check     # all three, without fixing
composer bench     # rendering cost compared to a hand-written component
```

## License

MIT. See [LICENSE.md](LICENSE.md).
