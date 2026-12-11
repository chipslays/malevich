<?php

declare(strict_types=1);

namespace Malevich\Support;

use Closure;
use Illuminate\Support\Arr;
use Stringable;

/**
 * Accumulates one or more class fragments - each of which may be a plain
 * string, an array, or a conditional array as accepted by Laravel's
 * Arr::toCssClasses() - and compiles them into a single, de-duplicated
 * class string.
 *
 * Instances are immutable, so callers can reuse the same starting list.
 */
final class ClassList implements Stringable
{
    /**
     * Compiled (but not yet split/de-duplicated) class fragments, in the
     * order they were added.
     *
     * @var list<string>
     */
    private array $compiled = [];

    /**
     * Compile the given classes and queue them for inclusion in the final
     * class string. Empty/falsy results are ignored.
     */
    public function add(mixed $classes): static
    {
        $compiled = Arr::toCssClasses($classes);

        if ($compiled === '') {
            return $this;
        }

        $clone = clone $this;
        $clone->compiled[] = $compiled;

        return $clone;
    }

    /**
     * Flatten every queued fragment into individual class names,
     * de-duplicate them (preserving first-seen order) and join them into
     * the final class string.
     */
    public function __toString(): string
    {
        return self::join($this->compiled);
    }

    /**
     * @internal
     *
     * @param  iterable<array-key, mixed>  $fragments
     * @param  (Closure(array-key, string): void)|null  $describe
     */
    public static function join(iterable $fragments, ?Closure $describe = null): string
    {
        $classes = [];

        foreach ($fragments as $label => $fragment) {
            $compiled = is_string($fragment) || $fragment === null ? (string) $fragment : Arr::toCssClasses($fragment);

            if ($describe !== null) {
                $describe($label, $compiled);
            }

            if ($compiled === '') {
                continue;
            }

            foreach (preg_split('/\s+/', $compiled, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $class) {
                $classes[$class] = true;
            }
        }

        return implode(' ', array_keys($classes));
    }
}
