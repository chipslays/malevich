<?php

declare(strict_types=1);

namespace Malevich;

use BackedEnum;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Stringable;
use UnitEnum;

/**
 * Everything a single component instance declared about its styling:
 * the class map of every option (@variant, @color, @size, ...), compound
 * rules (@compound) and base classes (@base), grouped by target.
 *
 * A target is a named, separately styled element of the component
 * ("icon", "label", ...). Declarations without a target belong to the
 * component's root element.
 */
final class Recipe
{
    /**
     * @var array<string, array<string, mixed>> [target][option] => class map
     */
    private array $options = [];

    /**
     * @var array<string, list<array{0: array<string, mixed>, 1: mixed}>> [target][] => [conditions, classes]
     */
    private array $compounds = [];

    /**
     * @var array<string, list<mixed>> [target][] => classes
     */
    private array $base = [];

    /**
     * @param  string  $defaultTarget  The name of the component's main element.
     */
    public function __construct(private readonly string $defaultTarget = 'default') {}

    /**
     * Classes an element always has. Accepts `(classes)` or `(target, classes)`.
     */
    public function base(mixed ...$args): self
    {
        [$target, $classes] = match (count($args)) {
            1 => [$this->defaultTarget, $args[0]],
            2 => [$args[0], $args[1]],
            default => throw new InvalidArgumentException("@base expects ('classes') or ('target', 'classes')."),
        };

        $this->base[$target][] = $classes;

        return $this;
    }

    /**
     * Accepts `(map)` or `(target, map)`.
     */
    public function option(string $option, mixed ...$args): self
    {
        [$target, $map] = match (count($args)) {
            1 => [$this->defaultTarget, $args[0]],
            2 => [$args[0], $args[1]],
            default => throw new InvalidArgumentException("@{$option} expects ([map]) or ('target', [map])."),
        };

        $this->options[$target][$option] = is_array($map) ? $map : ['*' => $map];

        return $this;
    }

    /**
     * Declare an option grouped by its values instead of by targets:
     *
     *     ->cases('variant', [
     *         'teal' => ['default' => 'bg-teal-600', 'title' => 'text-teal-100'],
     *         'dark' => ['default' => 'bg-gray-900', 'title' => 'text-white'],
     *     ])
     *
     * It fills the same [target][option][value] slots as one `option()` call per
     * target would, and merges into what is already declared for the option.
     * A value may also be plain classes (a string, list or boolean class map),
     * which style the root element. With when:, cases add compound rules
     * instead of unconditional classes, preserving existing option maps.
     *
     * @param  array<string, mixed>  $cases  [option value] => [target => classes]
     * @param  array<string, mixed>  $when  Additional conditions, all must match.
     */
    public function cases(string $option, array $cases, array $when = []): self
    {
        foreach ($cases as $value => $targets) {
            if (! is_array($targets) || array_is_list($targets) || self::isConditionalClassMap($targets)) {
                $targets = [$this->defaultTarget => $targets];
            }

            foreach (self::expandTargets($targets) as $target => $classes) {
                if ($when !== []) {
                    $this->options[$target][$option][$value] ??= [];
                    $conditions = $when;

                    if ($value !== '*') {
                        if (array_key_exists($option, $when)) {
                            $expected = $when[$option];
                            $expected = is_array($expected) ? $expected : [$expected];
                            $conditions[$option] = array_values(array_filter($expected, fn (mixed $choice) => self::conditionKey($choice) === (string) $value));
                        } else {
                            $conditions[$option] = $value;
                        }
                    }

                    $this->compound($target, $conditions, $classes);

                    continue;
                }

                $existing = $this->options[$target][$option][$value] ?? null;

                $this->options[$target][$option][$value] = $existing === null
                    ? $classes
                    : trim(Arr::toCssClasses($existing).' '.Arr::toCssClasses($classes));
            }
        }

        return $this;
    }

    /**
     * `'leading,trailing' => '...'` styles several elements alike: a target
     * map with one entry per element. A later entry for the same element
     * adds its classes to the earlier ones.
     *
     * @param  array<array-key, mixed>  $targets
     * @return array<string, mixed>
     */
    public static function expandTargets(array $targets): array
    {
        $expanded = [];

        foreach ($targets as $key => $classes) {
            foreach (explode(',', (string) $key) as $target) {
                $target = trim($target);

                if ($target === '') {
                    throw new InvalidArgumentException("Empty element name in the target key [{$key}].");
                }

                $expanded[$target] = array_key_exists($target, $expanded)
                    ? trim(Arr::toCssClasses($expanded[$target]).' '.Arr::toCssClasses($classes))
                    : $classes;
            }
        }

        return $expanded;
    }

    /** @param array<array-key, mixed> $classes */
    private static function isConditionalClassMap(array $classes): bool
    {
        foreach ($classes as $key => $value) {
            if (! is_int($key) && ! is_bool($value)) {
                return false;
            }
        }

        return true;
    }

    private static function conditionKey(mixed $value): ?string
    {
        return match (true) {
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof UnitEnum => $value->name,
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value), $value instanceof Stringable => (string) $value,
            default => null,
        };
    }

    /**
     * Accepts `(conditions, classes)`, `(target, conditions, classes)`, or
     * `(conditions, targets: [target => classes])` to style several
     * elements for the same combination at once.
     */
    public function compound(mixed ...$args): self
    {
        if (array_key_exists('targets', $args)) {
            return $this->compoundTargets($args);
        }

        [$target, $conditions, $classes] = match (count($args)) {
            2 => [$this->defaultTarget, $args[0], $args[1]],
            3 => $args,
            default => throw new InvalidArgumentException("@compound expects ([conditions], classes) or ('target', [conditions], classes)."),
        };

        $this->compounds[$target][] = [$conditions, $classes];

        return $this;
    }

    /**
     * `@compound([conditions], targets: ['default' => ..., 'icon' => ...])`:
     * the keys are always elements, so the classes may be any form a class
     * map accepts - a string, a list or a conditional array.
     *
     * @param  array<array-key, mixed>  $args
     */
    private function compoundTargets(array $args): self
    {
        $targets = $args['targets'];
        unset($args['targets']);

        if (array_keys($args) !== [0] || ! is_array($targets) || $targets === [] || array_is_list($targets)) {
            throw new InvalidArgumentException("@compound with targets: expects ([conditions], targets: ['target' => classes, ...]).");
        }

        foreach (self::expandTargets($targets) as $target => $classes) {
            $this->compounds[$target][] = [$args[0], $classes];
        }

        return $this;
    }

    /**
     * @return list<mixed>
     */
    public function baseFor(string $target): array
    {
        return $this->base[$target] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function optionsFor(string $target): array
    {
        return $this->options[$target] ?? [];
    }

    /**
     * @return list<array{0: array<string, mixed>, 1: mixed}>
     */
    public function compoundsFor(string $target): array
    {
        return $this->compounds[$target] ?? [];
    }

    /**
     * Every value the option knows about, on any target: the keys of its class
     * maps and the values its @compound conditions test for. Used to tell a
     * typo apart from a value that only styles some of the elements.
     *
     * @return list<mixed>
     */
    public function valuesOf(string $option): array
    {
        $values = [];

        foreach ($this->options as $options) {
            $values = [...$values, ...array_keys($options[$option] ?? [])];
        }

        foreach ($this->compounds as $compounds) {
            foreach ($compounds as [$conditions]) {
                if (array_key_exists($option, $conditions)) {
                    $expected = $conditions[$option];
                    $values = [...$values, ...(is_array($expected) ? array_values($expected) : [$expected])];
                }
            }
        }

        return array_values(array_filter($values, fn (mixed $value) => $value !== '*'));
    }

    public function hasOption(string $option): bool
    {
        foreach ($this->options as $options) {
            if (array_key_exists($option, $options)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function targets(): array
    {
        return array_values(array_unique([$this->defaultTarget, ...array_keys($this->base), ...array_keys($this->options), ...array_keys($this->compounds)]));
    }

    /**
     * Names of every option declared on any target - these are the
     * attributes the component consumes and must not render as HTML.
     *
     * @return list<string>
     */
    public function optionNames(): array
    {
        return array_values(array_unique(array_merge([], ...array_map(array_keys(...), array_values($this->options)))));
    }
}
