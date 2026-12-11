# Developing Malevich

The core and the component library use separate Git repositories. A typical workspace puts their checkouts next to one another.

```text
workspace/
  malevich/      malevich/malevich
  components/    malevich/components
```

## Work on the core

From `malevich/`, install the dev dependencies and run the tests, static analysis, and style checks.

```bash
composer install
composer check
```

Use `composer test -- --filter RenderingTest` to run a narrower set of tests, `composer lint` to apply the style rules, or `composer bench` to measure rendering performance.

## Try a core change in the component library

From `components/`, use Composer 2.8 or later and run these commands.

```bash
composer dev:link
composer check
composer serve
```

`dev:link` links `vendor/malevich/malevich` to the adjacent `malevich/` checkout through Composer's `path` repository. Composer uses an NTFS junction on Windows. To choose another checkout, set `MALEVICH_CORE_PATH` before running the command.

```powershell
$env:MALEVICH_CORE_PATH = 'C:/path/to/malevich'
composer dev:link
```

```bash
MALEVICH_CORE_PATH=/path/to/malevich composer dev:link
```

Edit PHP or Blade in `malevich/`, then rerun the tests in `components/` or refresh its Workbench. Each checkout has its own dependencies. Run `composer dev:link` again when you move a checkout, switch to another core path, or change Composer requirements or autoload rules. Composer writes the link settings to ignored `composer.local.json` and `composer.local.lock`. After a compatible release is available on Packagist, use `composer update` in `components/` to switch back to the released core.

## Verify and release the two packages

1. Run `composer check` in each repository. In `components`, run the **Local core integration** workflow with the core repository and ref to check the pair on Windows and Linux. It can test a core commit before there is a matching Packagist release.
2. Before pushing the first core release, confirm the destination repository and its package metadata. Keep the existing published tags at their original commits in the new core repository.
3. Publish core `3.0.0` and update the existing `malevich/malevich` Packagist entry to point at the core repository. Verify that a clean install can resolve the new release. [Editing a Packagist package URL](https://packagist.org/apidoc#edit-package)
4. With the new core available, run the component suite against the regular Composer manifest and release `malevich/components` `1.0.0` from its own repository. In a clean Laravel app, install only `malevich/components` and verify that Composer installs the core, Laravel discovers both providers, and Tailwind scans the package templates.
