<?php

namespace crocodicstudio\crudbooster\helpers;

/** Narrow compatibility helpers for legacy form and stored list values. */
final class PhpCompatibility
{
    public static function legacyLabels($value): ?string
    {
        // Existing stored array format only. Do not deserialize ordinary cells or objects.
        if (!is_string($value) || strpos($value, 'a:') !== 0) {
            return null;
        }

        $items = @unserialize($value, ['allowed_classes' => false]);
        if (!is_array($items)) {
            return null;
        }

        $labels = [];
        foreach ($items as $item) {
            if (is_array($item) && !empty($item['label']) && is_scalar($item['label'])) {
                $labels[] = (string) $item['label'];
            }
        }

        return $labels ? implode(', ', $labels) : null;
    }

    public static function multitext($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_array($value)) {
            throw new \InvalidArgumentException('Multitext requires an array.');
        }
        foreach ($value as $item) {
            if (!is_scalar($item) && $item !== null) {
                throw new \InvalidArgumentException('Multitext entries must be scalar.');
            }
        }

        return implode('|', $value);
    }
}
