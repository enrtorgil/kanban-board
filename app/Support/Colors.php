<?php

namespace App\Support;

class Colors
{
    /** Swatches for projects, columns, labels and contacts. */
    public const SWATCHES = [
        '#64748b', '#ef4444', '#f97316', '#f59e0b', '#84cc16', '#22c55e',
        '#14b8a6', '#06b6d4', '#3b82f6', '#6366f1', '#8b5cf6', '#ec4899',
    ];

    public const RULE = 'regex:/^#[0-9a-fA-F]{6}$/';

    public static function random(): string
    {
        return self::SWATCHES[array_rand(self::SWATCHES)];
    }

    /** Readable text color (dark or white) over a background. */
    public static function contrast(string $hex): string
    {
        [$r, $g, $b] = array_map('hexdec', str_split(ltrim($hex, '#'), 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160 ? '#1f2937' : '#ffffff';
    }

    public static function sanitize(?string $hex, ?string $fallback = null): string
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex)
            ? strtolower($hex)
            : ($fallback ?? self::SWATCHES[0]);
    }
}
