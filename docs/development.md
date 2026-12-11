# Developing Malevich

From the package checkout, install the dev dependencies and run the tests, static analysis, and style checks.

```bash
composer install
composer check
```

Use `composer test -- --filter RenderingTest` to run a narrower set of tests, `composer lint` to apply the style rules, or `composer bench` to measure rendering performance.

## Verify a release

1. Run `composer check`.
2. Before publishing, confirm that the Packagist entry for `malevich/malevich` points to the release repository. Keep published tags at their original commits. [Editing a Packagist package URL](https://packagist.org/apidoc#edit-package)
3. After publishing, install the new version in a clean Laravel app and render a Blade template using Malevich directives.
