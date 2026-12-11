# Artisan commands

| Command | What it does |
|---|---|
| `php artisan malevich:install` | Sets up the project: config, editor autocomplete. |
| `php artisan make:malevich button` | Creates a Blade component from the configured options and directives. |

## `malevich:install`

```bash
php artisan malevich:install
```

Optional, but sets everything up in one go:

- publishes `config/malevich.php`;
- writes [Tailwind autocomplete](07-tailwind.md#autocomplete-in-your-editor) settings into `.vscode/settings.json` (your other settings are kept);
- tells you whether [Tailwind conflicts](07-tailwind.md#class-conflicts) are handled.

It creates no components - those are yours.

```bash
php artisan malevich:install --no-vscode   # leave .vscode/settings.json alone
php artisan malevich:install --force       # overwrite an existing config/malevich.php
```

Prefer to do it by hand? Publish the config:

```bash
php artisan vendor:publish --tag malevich:config
```

## `make:malevich`

```bash
php artisan make:malevich button
php artisan make:malevich forms/input
php artisan make:malevich button --force
```

The command writes a Blade template with a usage example, a prop and an empty class map for each configured option, and an empty base declaration. It prints the tag to use in your views. Existing files are protected unless you pass `--force`.

The default destination is `resources/views/components`. The inputs `forms/input`, `forms.input`, and `forms/input.blade.php` all generate `forms/input.blade.php`. Set `path` and `prefix` in [the core configuration](13-configuration.md#application-components) to change the destination and tag namespace.

---

Next: [Configuration](13-configuration.md)
