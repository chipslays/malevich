<?php

declare(strict_types=1);

namespace Malevich\Support;

use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Malevich\Malevich;
use WeakMap;

/**
 * Adapts scoped input to declared Blade props without discarding its metadata.
 *
 * @internal
 */
final class ScopedProps
{
    public const SCOPE_VARIABLE = '__malevichScopedAttributes';

    /**
     * @var WeakMap<ComponentAttributeBag, array<string, mixed>>|null
     */
    private static ?WeakMap $attributes = null;

    /**
     * @param  array<array-key, mixed>  $props
     * @param  array<string, mixed>  $data  Blade's original component data, before attribute escaping.
     * @return array{ComponentAttributeBag, array<string, mixed>, array<string, mixed>}
     */
    public static function extract(ComponentAttributeBag $attributes, array $props, array $data = []): array
    {
        $declared = ComponentAttributeBag::extractPropNames($props);
        $remaining = $attributes->getAttributes();
        $aliases = [];
        $scoped = self::attributes($attributes);

        foreach ($remaining as $name => $value) {
            $parsed = TargetAttribute::parse((string) $name);

            if ($parsed === null || ! in_array($alias = TargetAttribute::propName($parsed), $declared, true)) {
                continue;
            }

            $dataName = Str::camel((string) $name);
            $aliases[$alias] = array_key_exists($dataName, $data) ? $data[$dataName] : $value;
            $scoped[$name] = $value;
            unset($remaining[$name]);
        }

        return [$aliases === [] ? $attributes : new ComponentAttributeBag($remaining), $aliases, $scoped];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function remember(ComponentAttributeBag $bag, array $attributes): void
    {
        if ($attributes === []) {
            return;
        }

        self::$attributes ??= new WeakMap;
        self::$attributes[$bag] = $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public static function attributes(ComponentAttributeBag $bag): array
    {
        return self::$attributes[$bag] ?? [];
    }

    /**
     * Props whose default is a boolean: `loading="false"` on the tag is the
     * string "false", which a template's `@if ($loading)` would take as true.
     *
     * @param  array<array-key, mixed>  $props
     * @return list<string>
     */
    public static function booleans(array $props): array
    {
        $names = [];

        foreach ($props as $name => $default) {
            if (is_string($name) && is_bool($default)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * "true" and "false" as booleans, as Malevich reads them for class maps.
     */
    public static function boolean(mixed $value): mixed
    {
        return match ($value) {
            'true' => true,
            'false' => false,
            default => $value,
        };
    }

    public static function compile(string $template): string
    {
        if (! str_contains($template, '@props')) {
            return $template;
        }

        $directives = Malevich::directives();
        $attributes = $directives['attributes'];
        $renderers = [$attributes, $directives['styled']];
        $names = array_fill_keys([...array_values($directives), ...Malevich::options()], true);
        $usesMalevich = false;

        $compiled = TagScanner::replaceDirectives($template, function (string $source, string $name, string $expression) use ($names, $renderers, &$usesMalevich): string {
            if ($name !== 'props' || $expression === '') {
                $usesMalevich = $usesMalevich || in_array($name, $renderers, true) || (isset($names[$name]) && $expression !== '');

                return $source;
            }

            $expression = trim(substr(ltrim($expression), 1, -1));

            if ($expression === '$__malevichPropDefaults') {
                return $source;
            }

            return '<?php '
                .'$__malevichPropDefaults = '.$expression.'; '
                .'[$attributes, $__malevichPropAliases, $'.self::SCOPE_VARIABLE.'] = \\'.self::class.'::extract('
                .'$attributes ?? new \\Illuminate\\View\\ComponentAttributeBag, $__malevichPropDefaults, $__data ?? []); '
                .'foreach ($__malevichPropAliases as $__malevichPropName => $__malevichPropValue) { ${$__malevichPropName} = $__malevichPropValue; } '
                .'unset($__malevichPropAliases, $__malevichPropName, $__malevichPropValue); ?>'
                .'@props($__malevichPropDefaults)'
                .'<?php \\'.self::class.'::remember($attributes, $'.self::SCOPE_VARIABLE.'); '
                .'foreach (\\'.self::class.'::booleans($__malevichPropDefaults) as $__malevichPropName) { ${$__malevichPropName} = \\'.self::class.'::boolean(${$__malevichPropName} ?? null); } '
                .'unset($__malevichPropDefaults, $__malevichPropName); ?>';
        }, function (array $tag) use ($attributes, &$usesMalevich): string {
            $usesMalevich = $usesMalevich || (str_contains($tag['attributes'], '@'.$attributes) && TagScanner::findDirective($tag['attributes'], $attributes) !== null);

            return $tag[0];
        });

        return $usesMalevich ? $compiled : $template;
    }
}
