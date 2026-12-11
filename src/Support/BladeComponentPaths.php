<?php

declare(strict_types=1);

namespace Malevich\Support;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\FileViewFinder;

/** Resolves the template paths and names already registered with Laravel Blade. */
final class BladeComponentPaths
{
    public static function applicationPath(): ?string
    {
        $path = config('malevich.path');

        return is_string($path) && trim($path) !== '' ? $path : null;
    }

    public static function applicationPrefix(): ?string
    {
        $prefix = config('malevich.prefix');

        return is_string($prefix) && $prefix ? $prefix : null;
    }

    public static function applicationTag(string $name): string
    {
        $prefix = self::applicationPrefix();

        return 'x-'.($prefix === null ? '' : $prefix.'::').str_replace(['/', '\\'], '.', $name);
    }

    public static function registerApplicationDirectory(): void
    {
        $path = self::applicationPath();

        if ($path === null || ! is_dir($path)) {
            return;
        }

        $prefix = self::applicationPrefix();

        foreach (Blade::getAnonymousComponentPaths() as $registration) {
            if ($registration['path'] === $path && $registration['prefix'] === $prefix) {
                return;
            }
        }

        Blade::anonymousComponentPath($path, $prefix);
    }

    /**
     * The tag name a component file is used by, without the `x-`
     * (e.g. "button", "forms.input", "ui::badge"), or null when the file is
     * not in a components folder.
     */
    public static function nameOf(FileViewFinder $finder, string $path): ?string
    {
        $path = realpath($path);

        if ($path === false) {
            return null;
        }

        foreach (self::directories($finder) as [$directory, $prefix]) {
            if (str_starts_with($path, $directory.DIRECTORY_SEPARATOR) && str_ends_with($path, '.blade.php')) {
                $tags = self::tags(substr($path, strlen($directory) + 1), $prefix);

                // `card/index.blade.php` is used as <x-card>: the shortest name is the tag.
                return end($tags) ?: null;
            }
        }

        return null;
    }

    /**
     * Folders with anonymous components and their tag prefix.
     *
     * @return list<array{0: string, 1: string|null}>
     */
    public static function directories(FileViewFinder $finder): array
    {
        // In the order Blade looks a tag up, so the first match wins here too:
        // anonymous namespaces, anonymous paths, then "components.*" in every view path.
        $directories = [];
        $hints = $finder->getHints();

        foreach (Blade::getAnonymousComponentNamespaces() as $prefix => $namespace) {
            [$hint, $directory] = array_pad(explode('::', $namespace, 2), 2, '');

            foreach ($hints[$hint] ?? [] as $root) {
                $directories[] = [rtrim($root.'/'.str_replace('.', '/', $directory), '/'), $prefix];
            }
        }

        foreach (Blade::getAnonymousComponentPaths() as $path) {
            $directories[] = [$path['path'], $path['prefix'] ?: null];
        }

        foreach ($finder->getPaths() as $path) {
            $directories[] = [$path.'/components', null];
        }

        $unique = [];

        foreach ($directories as [$directory, $prefix]) {
            $real = realpath($directory);

            if ($real !== false && is_dir($real)) {
                $unique[$real.'|'.$prefix] = [$real, $prefix];
            }
        }

        return array_values($unique);
    }

    /**
     * The tags a file (path relative to its components folder) is
     * available as: `forms/input.blade.php` is
     * "forms.input", `card/index.blade.php` and `card/card.blade.php` are
     * "card" as well.
     *
     * @return list<string>
     */
    public static function tags(string $relativePath, ?string $prefix): array
    {
        $name = str_replace(['/', '\\'], '.', substr($relativePath, 0, -strlen('.blade.php')));
        $names = [$name];

        $segments = explode('.', $name);

        if (count($segments) > 1 && in_array(end($segments), ['index', $segments[count($segments) - 2]], true)) {
            $names[] = implode('.', array_slice($segments, 0, -1));
        }

        return array_map(fn (string $name) => ($prefix ? $prefix.'::' : '').$name, $names);
    }
}
