<?php

declare(strict_types=1);

namespace Malevich\Support;

use InvalidArgumentException;
use Malevich\Malevich;
use Malevich\MalevichManager;

/**
 * Compiles `@attributes` on plain HTML tags.
 *
 * The element is resolved right before the tag, so debug mode can print an
 * explanation in front of it, and printed inside the tag:
 *
 *     <?php $__malevichAttributes = ...; echo $__malevichAttributes->debugComment(); ?><span<?php echo $__malevichAttributes->inTag(); ?>>
 *
 * A `class="..."` next to `@attributes` is the element's own classes: it
 * works like `@base`, so the option maps go on top of it. It is moved into
 * the `class:` argument first, so the tag never gets two `class` attributes
 * (the browser would silently drop the second one):
 *
 *     <span @attributes('chip') class="size-4 {{ $extra }}">
 *     -> @attributes('chip', class: 'size-4 '.e($extra))
 *
 * `<x-...>` tags are handled by ComponentTagCompiler.
 */
final class HtmlTagCompiler
{
    public static function compile(string $template): string
    {
        $directive = Malevich::directive('attributes');
        $needle = '@'.$directive;

        if (! str_contains($template, $needle)) {
            return $template;
        }

        return TagScanner::replaceTags($template, '(?!x[-:])[a-zA-Z][\w\-:.]*', function (array $tag) use ($directive, $needle): string {
            $attributes = $tag['attributes'];

            if (! str_contains($attributes, $needle)) {
                return $tag[0];
            }

            $found = TagScanner::findDirective($attributes, $directive);

            if ($found === null) {
                return $tag[0];
            }

            // inTag() adds a leading space only when it has output.
            $edits = [self::edit($attributes, $found, '<?php echo $'.MalevichManager::ATTRIBUTES_VARIABLE.'->inTag(); ?>')];
            $arguments = $found['arguments'];
            $classes = TagScanner::findClasses($attributes);

            if ($classes !== []) {
                if (count($classes) > 1) {
                    throw new InvalidArgumentException("Malevich: <{$tag['name']}> has more than one class attribute next to @{$directive}.");
                }

                [$class] = $classes;
                $arguments = self::withClass($tag['name'], $arguments, $class['value'], $directive);
                $edits[] = self::edit($attributes, $class, '');
                usort($edits, static fn (array $a, array $b) => $b[0] <=> $a[0]);
            }

            foreach ($edits as [$offset, $length, $replacement]) {
                $attributes = substr_replace($attributes, $replacement, $offset, $length);
            }

            return TagScanner::resolveBefore($arguments).TagScanner::rebuild($tag, $attributes);
        });
    }

    /**
     * @param  array{offset: int, length: int, ...}  $match
     * @return array{int, int, string}
     */
    private static function edit(string $attributes, array $match, string $replacement): array
    {
        $start = $match['offset'];

        while ($start > 0 && ctype_space($attributes[$start - 1])) {
            $start--;
        }

        return [$start, $match['offset'] + $match['length'] - $start, $replacement];
    }

    private static function withClass(string $tag, string $arguments, string $class, string $directive): string
    {
        $arguments = ConstantExpression::split($arguments);

        foreach ($arguments as $argument) {
            if (preg_match('/^class\s*:/', $argument)) {
                throw new InvalidArgumentException("Malevich: <{$tag}> has both class=\"...\" and @{$directive}(class: ...). Keep one of them.");
            }
        }

        $arguments[] = 'class: '.self::expression($tag, $class, $directive);

        return implode(', ', $arguments);
    }

    /**
     * Turn `size-4 {{ $extra }}` into the PHP expression `'size-4 '.e($extra)`.
     */
    private static function expression(string $tag, string $value, string $directive): string
    {
        $parts = preg_split('/(\{\{.*?\}\}|\{!!.*?!!\})/s', $value, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $expressions = [];

        foreach ($parts as $part) {
            if (str_starts_with($part, '{!!')) {
                throw new InvalidArgumentException("Malevich: <{$tag}> uses {!! !!} inside class=\"...\" next to @{$directive}. Use {{ }} or @{$directive}(class: ...).");
            }

            if (str_starts_with($part, '{{')) {
                $expressions[] = 'e('.trim(substr($part, 2, -2)).')';

                continue;
            }

            if (preg_match('/@\w|<\?/', $part)) {
                throw new InvalidArgumentException("Malevich: <{$tag}> has a Blade directive inside class=\"...\" next to @{$directive}. Use @{$directive}(class: ...) instead.");
            }

            $expressions[] = var_export($part, true);
        }

        return $expressions === [] ? "''" : implode('.', $expressions);
    }
}
