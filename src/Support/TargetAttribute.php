<?php

declare(strict_types=1);

namespace Malevich\Support;

use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use WeakMap;

/**
 * A target:attribute name, optionally followed by .modifier[argument].
 */
final class TargetAttribute
{
    private const PREFIX = 'malevich-target-';

    private const MARKER = '##MALEVICH-TARGET:';

    /**
     * @var WeakMap<ComponentAttributeBag, array{
     *     list<array-key>,
     *     array<array-key, array{target: string, name: string, modifiers: array<string, string|bool|null>}>
     * }>|null
     */
    private static ?WeakMap $indexes = null;

    /**
     * @param  array{target: string, name: string}  $attribute
     */
    public static function propName(array $attribute): string
    {
        return Str::camel($attribute['target'].'-'.$attribute['name']);
    }

    /**
     * @return array{target: string, name: string, modifiers: array<string, string|bool|null>}|null
     */
    public static function parse(string $name): ?array
    {
        // Called for every attribute of every component: skip the regex for plain names.
        if (! str_contains($name, ':')) {
            return null;
        }

        if (! preg_match('/^(?<target>[\w-]+):(?<name>[\w-]+)(?<modifiers>(?:\.[\w-]+(?:\[[^\[\]\s]*\])?)*)$/D', $name, $match)) {
            return null;
        }

        $modifiers = [];

        if ($match['modifiers'] !== '') {
            preg_match_all('/\.([\w-]+)(?:\[([^\[\]]*)\])?/', $match['modifiers'], $parts, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

            foreach ($parts as $part) {
                $modifiers[$part[1]] = match ($part[2]) {
                    null, 'true' => true,
                    'false' => false,
                    '' => null,
                    default => $part[2],
                };
            }
        }

        return ['target' => $match['target'], 'name' => $match['name'], 'modifiers' => $modifiers];
    }

    /**
     * Values belong to the current render. Only the ordered names are cached.
     *
     * @internal
     *
     * @param  array<array-key, mixed>  $attributes
     * @return array<array-key, array{target: string, name: string, modifiers: array<string, string|bool|null>}>
     */
    public static function index(ComponentAttributeBag $bag, array $attributes): array
    {
        if ($attributes === []) {
            return [];
        }

        $keys = array_keys($attributes);
        $cached = self::$indexes[$bag] ?? null;

        if ($cached !== null && $cached[0] === $keys) {
            return $cached[1];
        }

        $index = [];

        foreach ($keys as $name) {
            $parsed = self::parse((string) $name);

            if ($parsed !== null) {
                $index[$name] = $parsed;
            }
        }

        self::$indexes ??= new WeakMap;
        self::$indexes[$bag] = [$keys, $index];

        return $index;
    }

    /**
     * Restore transported names after Blade has parsed component tags, before
     * their attributes reach any component (including ordinary Blade views).
     */
    public static function restore(string $template): string
    {
        if (! str_contains($template, self::MARKER) || ! preg_match('/##MALEVICH-TARGET:([a-f0-9]{32})##/', $template, $marker, PREG_OFFSET_CAPTURE)) {
            return $template;
        }

        [$text, $offset] = $marker[0];
        $id = $marker[1][0];
        $pattern = "/'(malevich-target-h|malevichTargetH)".$id."x((?:[a-f0-9]{2})+)'(?=\s*=>)/";

        $restored = preg_replace_callback($pattern, function (array $match): string {
            $name = (string) hex2bin($match[2]);

            return self::parse($name) === null ? $match[0] : var_export($match[1] === 'malevich-target-h' ? $name : Str::camel($name), true);
        }, $template, count: $matches);

        return $restored === null || $matches === 0 ? $template : substr_replace($restored, '', $offset, strlen($text));
    }

    /**
     * Blade does not accept brackets in attribute names. Transport only the
     * name as hex; Blade still handles values, bindings and escaping itself.
     */
    public static function compile(string $template): string
    {
        // Most brackets come from PHP arrays. Scan tags only when an
        // attribute name could have a modifier with a bracketed argument.
        if (! str_contains($template, '[') || ! preg_match('/(?<=\s):?[\w-]+:[\w-]+(?:\.[\w-]+)+\[/', $template)) {
            return $template;
        }

        // The precompiler can ignore keys in user-authored PHP and Blade expressions.
        $id = null;
        $compiled = TagScanner::replaceTags($template, '\s*x[-:][\w\-:.]*', function (array $tag) use ($template, &$id): string {
            $attributes = preg_replace_callback('/(?:"[^"]*"|\'[^\']*\'|\{\{.*?\}\}|\{!!.*?!!\})(*SKIP)(*FAIL)|(?<=\s)(:?[\w-]+:[\w-]+(?:\.[\w-]+(?:\[[^\[\]\s]*\])?)+)(?==|\s|$)/s', function (array $match) use ($template, &$id): string {
                $name = $match[1];
                $bound = str_starts_with($name, ':');
                $plain = $bound ? substr($name, 1) : $name;

                if (! str_contains($plain, '[') || self::parse($plain) === null) {
                    return $match[0];
                }

                if ($id === null) {
                    $id = hash('xxh128', $template);
                    while (str_contains($template, $id)) {
                        $id = hash('xxh128', $id);
                    }
                }

                return ($bound ? ':' : '').self::PREFIX.'h'.$id.'x'.bin2hex($plain);
            }, $tag['attributes']) ?? $tag['attributes'];

            return TagScanner::rebuild($tag, $attributes);
        });

        return $id === null || $compiled === $template ? $template : self::MARKER.$id.'##'.$compiled;
    }
}
