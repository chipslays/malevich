<?php

declare(strict_types=1);

namespace Malevich\Support;

use Closure;
use Malevich\Malevich;
use Malevich\MalevichManager;

/**
 * The regex building blocks shared by the tag compilers: finding the tags
 * of a template and the `@attributes(...)` / `class="..."` among their attributes.
 */
final class TagScanner
{
    /**
     * Balanced parentheses. Quoted strings inside may hold any character,
     * so `@attributes(merge: ['title' => 'a)b'])` is read as a whole.
     */
    public const PARENS = '(?<parens>\((?:[^()\'"]++|\'(?:[^\'\\\\]|\\\\.)*+\'|"(?:[^"\\\\]|\\\\.)*+"|(?&parens))*+\))';

    /**
     * Quoted values and echoes inside a tag, which are text, not attributes.
     */
    private const QUOTED = '"[^"]*"|\'[^\']*\'|\{\{.*?\}\}|\{!!.*?!!\}';

    private const ECHO = '\{\{.*?\}\}|\{!!.*?!!\}';

    private const TAG_NAME = '[a-zA-Z][\w\-:.]*';

    private const RAW_TAG = '(?i:(?<rawOpening><(?<raw>script|style|textarea|title)(?=[\s>]|<\?(?:php\b|=))'
        .'(?:<\?(?:php\b|=).*?\?>|@\w+\s*(?&parens)|"[^"]*"|\'[^\']*\'|[^\'">])*+>)'
        .'(?<rawBody>.*?)<\/\k<raw>\s*>)';

    private const LITERAL_BLOCKS = '@verbatim\b.*?@endverbatim\b'
        .'|\{\{--.*?--\}\}|<!--.*?-->'
        .'|<\?(?:php\b|=).*?\?>'
        .'|(?<!@)@php\s*(?&parens)'
        .'|(?<!@)@php\b(?!\s*\().*?@endphp\b';

    /**
     * Replace every tag whose name matches $name. The callback receives the
     * match (`name`, `attributes`, and `0` for the whole tag) and returns
     * the replacement. If the regex gives up (e.g. on a huge template), the
     * template is returned untouched rather than emptied.
     *
     * @param  Closure(array<int|string, string>): string  $callback
     */
    public static function replaceTags(string $template, string $name, Closure $callback): string
    {
        return preg_replace_callback(self::tagPattern(includeRaw: true), function (array $match) use ($name, $callback): string {
            if (($match['raw'] ?? '') !== '') {
                return preg_match('/\A(?:'.$name.')\z/', $match['raw'])
                    ? self::replaceRawOpening($match, $callback)
                    : $match[0];
            }

            return preg_match('/\A(?:'.$name.')\z/', $match['name']) ? $callback($match) : $match[0];
        }, $template) ?? $template;
    }

    /**
     * Every tag whose name matches $name, with its offset in the template.
     *
     * @return list<array{name: string, attributes: string, offset: int}>
     */
    public static function findTags(string $template, string $name): array
    {
        if (! preg_match_all(self::tagPattern(), $template, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $tags = [];
        foreach ($matches as $match) {
            if (preg_match('/\A(?:'.$name.')\z/', $match['name'][0])) {
                $tags[] = ['name' => $match['name'][0], 'attributes' => $match['attributes'][0], 'offset' => $match[0][1]];
            }
        }

        return $tags;
    }

    /**
     * Plain `name="value"` attributes of a tag. Bound (`:name`), echoed and
     * valueless attributes are left out: their value is not known here.
     *
     * @return array<string, string>
     */
    public static function staticAttributes(string $attributes): array
    {
        preg_match_all('/(?:'.self::QUOTED.')(*SKIP)(*FAIL)|(?<=\s)(?<name>[\w\-.:\[\]]+)\s*=\s*(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\')/s', $attributes, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $static = [];

        foreach ($matches as $match) {
            $value = (string) ($match['double'] ?? $match['single'] ?? '');

            if (! str_contains($value, '{{') && ! str_contains($value, '{!!') && ! str_contains($value, '@')) {
                $static[(string) $match['name']] = $value;
            }
        }

        return $static;
    }

    private static function tagPattern(bool $includeRaw = false): string
    {
        return '/(?(DEFINE)'.self::PARENS.')'.self::literalBlocks()
            .'|'.self::RAW_TAG.($includeRaw ? '' : '(*SKIP)(*FAIL)')
            .'|(?<!@)@@?\w+\s*(?&parens)(*SKIP)(*FAIL)|'.self::openingTag().'/xs';
    }

    private static function literalBlocks(bool $skipEchoes = true): string
    {
        return '(?:'.self::LITERAL_BLOCKS.($skipEchoes ? '|'.self::ECHO : '').')(*SKIP)(*FAIL)';
    }

    private static function openingTag(): string
    {
        return '
            <(?<name>\s*'.self::TAG_NAME.')
            (?=[\s\/>]|<\?(?:php\b|=))
            (?<attributes>
                (?:
                    \s+
                    (?:
                        @\w+(?:\s*(?&parens))?
                        | \{\{.*?\}\}
                        | \{!!.*?!!\}
                        | [\w\-:.@%\[\]!\#]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\'"=<>\s]+))?
                    )
                    | <\?(?:php\b|=).*?\?>
                )*
                \s*
            )
            \/?>';
    }

    /**
     * Visit directives in template text, and optionally directives in an opening tag.
     * A directive's arguments are consumed together, including nested expressions.
     *
     * @param  Closure(string, string, string): string  $directive
     * @param  (Closure(array<int|string, string>): string)|null  $tag
     */
    public static function replaceDirectives(string $template, Closure $directive, ?Closure $tag = null): string
    {
        $pattern = '/(?(DEFINE)'.self::PARENS.')'.self::literalBlocks()
            .'|'.self::RAW_TAG.'|'.self::openingTag()
            .'|(?<![@\w])(?:@@\w+(?:\s*(?&parens))?|@(?<directive>\w+)(?<expression>\s*(?&parens))?)/xs';

        return preg_replace_callback($pattern, function (array $match) use ($directive, $tag): string {
            if (($match['raw'] ?? '') !== '') {
                return $tag === null ? $match[0] : self::replaceRawOpening($match, $tag);
            }

            if (($match['name'] ?? '') !== '') {
                return $tag === null ? $match[0] : $tag($match);
            }

            return isset($match['directive']) ? $directive($match[0], $match['directive'], $match['expression'] ?? '') : $match[0];
        }, $template) ?? $template;
    }

    /**
     * Blade also sees custom directives in HTML attribute values and raw text.
     * Apply Blade's escape in those contexts before it compiles statements.
     *
     * @param  list<string>  $names
     */
    public static function escapeLiteralDirectives(string $template, array $names): string
    {
        $names = implode('|', array_map(fn (string $name) => preg_quote($name, '/'), $names));
        $directive = '(?<![@\w])@(?=(?:'.$names.')\b(?!::))';

        if (! preg_match('/'.$directive.'/', $template)) {
            return $template;
        }

        $literal = '/(?(DEFINE)'.self::PARENS.')'.self::literalBlocks(skipEchoes: false).'|'.$directive.'/s';
        $escape = static fn (string $text): string => str_contains($text, '@')
            ? (preg_replace($literal, '@@', $text) ?? $text)
            : $text;

        $escapeTag = static function (array $tag) use ($escape): string {
            $attributes = $tag['attributes'];

            if (! str_contains($attributes, '@')) {
                return $tag[0];
            }

            $escaped = preg_replace_callback('/(?(DEFINE)'.self::PARENS.')'
                .'(?:<\?(?:php\b|=).*?\?>|@\w+\s*(?&parens))(*SKIP)(*FAIL)'
                .'|'.self::ECHO.'|=\s*(?:"[^"]*"|\'[^\']*\'|[^\'"=<>\s]+)/s',
                static fn (array $value): string => $escape($value[0]),
                $attributes,
            );

            return $escaped === null || $escaped === $attributes ? $tag[0] : self::rebuild($tag, $escaped);
        };

        $pattern = '/(?(DEFINE)'.self::PARENS.')'.self::literalBlocks(skipEchoes: false)
            .'|'.self::RAW_TAG.'|(?<echo>'.self::ECHO.')|(?<!@)@@?\w+\s*(?&parens)(*SKIP)(*FAIL)|'.self::openingTag().'/xs';

        return preg_replace_callback($pattern, function (array $match) use ($escape, $escapeTag): string {
            if (($match['raw'] ?? '') !== '') {
                $opening = self::rawOpening($match);

                return $opening === null ? $escape($match[0]) : $escapeTag($opening)
                    .$escape($match['rawBody'])
                    .substr($match[0], strlen($match['rawOpening']) + strlen($match['rawBody']));
            }

            if (($match['echo'] ?? '') !== '') {
                return $escape($match[0]);
            }

            return $escapeTag($match);
        }, $template) ?? $template;
    }

    /**
     * The raw span protects its body even when the opening tag uses syntax
     * the attribute scanner does not understand.
     *
     * @param  array<int|string, string>  $match
     * @return array<int|string, string>|null
     */
    private static function rawOpening(array $match): ?array
    {
        $pattern = '/\A(?(DEFINE)'.self::PARENS.')'.self::openingTag().'\z/xs';

        return preg_match($pattern, $match['rawOpening'], $opening) ? $opening : null;
    }

    /**
     * @param  array<int|string, string>  $match
     * @param  Closure(array<int|string, string>): string  $callback
     */
    private static function replaceRawOpening(array $match, Closure $callback): string
    {
        $opening = self::rawOpening($match);

        return $opening === null ? $match[0] : $callback($opening).substr($match[0], strlen($match['rawOpening']));
    }

    /**
     * PHP that resolves the element of `@attributes(...)` into a variable and,
     * in debug mode, prints its explanation - to be put right before the tag.
     */
    public static function resolveBefore(string $arguments): string
    {
        $variable = '$'.MalevichManager::ATTRIBUTES_VARIABLE;
        $arguments = $arguments === '' ? '' : ", {$arguments}";

        return "<?php {$variable} = \\".Malevich::class."::attributes(\$attributes ?? null, get_defined_vars(){$arguments}); echo {$variable}->debugComment(); ?>";
    }

    /**
     * The tag with its attributes replaced, everything else kept as it was.
     *
     * @param  array<int|string, string>  $tag  A match from replaceTags().
     */
    public static function rebuild(array $tag, string $attributes): string
    {
        return '<'.$tag['name'].$attributes.substr($tag[0], 1 + strlen($tag['name']) + strlen($tag['attributes']));
    }

    /**
     * Find `@name` or `@name(...)` (e.g. `@attributes`) among the attributes of a tag,
     * skipping quoted values and echoes.
     *
     * @return array{offset: int, length: int, arguments: string}|null
     */
    public static function findDirective(string $attributes, string $directive): ?array
    {
        $pattern = '/(?(DEFINE)'.self::PARENS.')(?:'.self::QUOTED.')(*SKIP)(*FAIL)|(?<=\s)@'.preg_quote($directive, '/').'(?<expression>\s*(?&parens))?(?=\s|$)/s';

        if (! preg_match($pattern, $attributes, $found, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $parens = trim($found['expression'][0] ?? '');

        return [
            'offset' => $found[0][1],
            'length' => strlen($found[0][0]),
            'arguments' => trim(substr($parens === '' ? '()' : $parens, 1, -1)),
        ];
    }

    /**
     * Every `class=...` attribute of a tag (quoted or not), skipping quoted
     * values and echoes.
     *
     * @return list<array{offset: int, length: int, value: string}>
     */
    public static function findClasses(string $attributes): array
    {
        $pattern = '/(?:'.self::QUOTED.')(*SKIP)(*FAIL)|(?<=\s)(?i:class)\s*=\s*(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\'|(?<bare>[^\'"=<>\s]+))/s';

        preg_match_all($pattern, $attributes, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        return array_map(fn (array $match) => [
            'offset' => (int) $match[0][1],
            'length' => strlen((string) $match[0][0]),
            'value' => (string) ($match['double'][0] ?? $match['single'][0] ?? $match['bare'][0] ?? ''),
        ], $matches);
    }
}
