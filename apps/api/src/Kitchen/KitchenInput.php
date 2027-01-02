<?php

declare(strict_types=1);

namespace App\Kitchen;

use Symfony\Component\HttpFoundation\Request;

// Reads and checks the JSON bodies of the kitchen API: errors are codes by field, as at sign-up.
final class KitchenInput
{
    private const int MAX_INGREDIENTS = 60;
    private const int MAX_STEPS = 40;

    /**
     * @return array<array-key, mixed>
     */
    public static function body(Request $request): array
    {
        $body = json_decode($request->getContent(), true);

        return \is_array($body) ? $body : [];
    }

    /**
     * @param array<array-key, mixed> $body
     *
     * @return array{0: ?array{name: string, servings: int, ingredients: list<array{name: string, quantity: ?float, unit: ?Unit}>, steps: list<string>}, 1: array<string, string>}
     */
    public static function recipe(array $body): array
    {
        $errors = [];
        $name = self::text($body['name'] ?? null);
        if ('' === $name || mb_strlen($name) > 120) {
            $errors['name'] = '' === $name ? 'required' : 'too_long';
        }
        $servings = self::servings($body['servings'] ?? null);
        if (null === $servings) {
            $errors['servings'] = 'invalid';
        }

        $ingredients = [];
        $rows = \is_array($body['ingredients'] ?? null) ? $body['ingredients'] : [];
        if (\count($rows) > self::MAX_INGREDIENTS) {
            $errors['ingredients'] = 'too_many';
        }
        foreach (\array_slice($rows, 0, self::MAX_INGREDIENTS) as $index => $row) {
            [$line, $error] = self::line(\is_array($row) ? $row : []);
            null === $line ? $errors['ingredients.'.$index] = $error : $ingredients[] = ['name' => $line->name, 'quantity' => $line->quantity, 'unit' => $line->unit];
        }

        $steps = [];
        $texts = \is_array($body['steps'] ?? null) ? $body['steps'] : [];
        if (\count($texts) > self::MAX_STEPS) {
            $errors['steps'] = 'too_many';
        }
        foreach (\array_slice($texts, 0, self::MAX_STEPS) as $index => $text) {
            $step = self::text($text);
            if (mb_strlen($step) > 1000) {
                $errors['steps.'.$index] = 'too_long';
            } elseif ('' !== $step) {
                $steps[] = $step;
            }
        }

        return [] === $errors && null !== $servings
            ? [['name' => $name, 'servings' => $servings, 'ingredients' => $ingredients, 'steps' => $steps], []]
            : [null, $errors];
    }

    /**
     * @param array<array-key, mixed> $row
     *
     * @return array{0: ?Line, 1: string}
     */
    public static function line(array $row): array
    {
        $name = self::text($row['name'] ?? null);
        if ('' === $name || mb_strlen($name) > 80) {
            return [null, '' === $name ? 'required' : 'too_long'];
        }
        $quantity = $row['quantity'] ?? null;
        if (null !== $quantity && (!\is_int($quantity) && !\is_float($quantity) || $quantity <= 0 || $quantity > 100000)) {
            return [null, 'invalid_quantity'];
        }
        $unit = \is_string($row['unit'] ?? null) ? Unit::tryFrom($row['unit']) : null;
        if (null !== ($row['unit'] ?? null) && null === $unit) {
            return [null, 'invalid_unit'];
        }

        return [new Line($name, null === $quantity ? null : (float) $quantity, null === $quantity ? null : $unit), ''];
    }

    public static function servings(mixed $value): ?int
    {
        return \is_int($value) && $value >= 1 && $value <= 50 ? $value : null;
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? trim($value) : '';
    }
}
