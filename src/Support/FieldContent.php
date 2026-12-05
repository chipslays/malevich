<?php

declare(strict_types=1);

namespace Malevich\Support;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentSlot;

/**
 * The label and validation messages shared by the kit's form controls.
 *
 * @internal
 */
final readonly class FieldContent
{
    public mixed $error;

    public bool $hasLabel;

    public bool $hasDescription;

    public bool $hasErrorMessage;

    public function __construct(
        mixed $label,
        mixed $description,
        mixed $error,
        ?string $name,
        MessageBag|ViewErrorBag|null $errors,
    ) {
        // Laravel reports array input names in dot notation.
        $key = $name ? rtrim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.') : null;

        if ($error === null && $key && $errors?->has($key)) {
            $error = $errors->first($key);
        }

        $this->error = $error;
        $this->hasLabel = self::filled($label);
        $this->hasDescription = self::filled($description);
        $this->hasErrorMessage = $this->error !== true && self::filled($this->error);
    }

    public function invalid(): bool
    {
        return $this->error === true || $this->hasErrorMessage;
    }

    public function descriptionId(string $id): ?string
    {
        return $this->hasDescription ? "{$id}-description" : null;
    }

    public function errorId(string $id): ?string
    {
        return $this->hasErrorMessage ? "{$id}-error" : null;
    }

    public function describedBy(?string $id, ?string $existing = null): ?string
    {
        if ($id === null) {
            return $existing ?: null;
        }

        return implode(' ', array_filter([$existing, $this->descriptionId($id), $this->errorId($id)])) ?: null;
    }

    private static function filled(mixed $value): bool
    {
        return $value instanceof ComponentSlot
            ? $value->hasActualContent()
            : $value !== null && $value !== false && trim((string) $value) !== '';
    }
}
