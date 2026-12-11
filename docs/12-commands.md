# Artisan commands

| Command | What it does |
|---|---|
| `php artisan malevich:install` | Sets up the project: config, editor autocomplete. |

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

---

Next: [Configuration](13-configuration.md)
