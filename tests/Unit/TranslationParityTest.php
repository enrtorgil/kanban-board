<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TranslationParityTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function files(): array
    {
        return array_combine(
            $names = array_map('basename', glob(__DIR__.'/../../lang/en/*.php')),
            array_map(fn ($name) => [$name], $names),
        );
    }

    #[DataProvider('files')]
    public function test_spanish_has_the_same_keys_as_english(string $file): void
    {
        $flatten = function (array $items, string $prefix = '') use (&$flatten): array {
            $keys = [];
            foreach ($items as $key => $value) {
                $keys = array_merge($keys, is_array($value) && $value !== [] ? $flatten($value, "{$prefix}{$key}.") : ["{$prefix}{$key}"]);
            }

            return $keys;
        };

        $en = $flatten(require __DIR__."/../../lang/en/{$file}");
        $es = $flatten(require __DIR__."/../../lang/es/{$file}");

        $this->assertSame([], array_values(array_diff($en, $es)), "Missing in es/{$file}");
        $this->assertSame([], array_values(array_diff($es, $en)), "Missing in en/{$file}");
    }
}
