<?php

declare(strict_types=1);

/*
 * Every text of the package is in its lang files, English by default and Dutch beside it. A key in
 * one language and not the other would show the key itself to a user of that language.
 */

/**
 * @param  array<array-key, mixed>  $texts
 * @return list<string>
 */
function translationKeys(array $texts, string $prefix = ''): array
{
    $keys = [];

    foreach ($texts as $key => $value) {
        $keys = [...$keys, ...(is_array($value) ? translationKeys($value, $prefix.$key.'.') : [$prefix.$key])];
    }

    return $keys;
}

test('English and Dutch have the same texts, none of them empty', function (): void {
    $english = require __DIR__.'/../../lang/en/edge.php';
    $dutch = require __DIR__.'/../../lang/nl/edge.php';

    expect(translationKeys($dutch))->toEqualCanonicalizing(translationKeys($english));

    array_walk_recursive($dutch, fn (mixed $text) => expect(is_string($text) && trim($text) !== '')->toBeTrue());
});

test('the code asks only for texts the lang file has', function (): void {
    $english = translationKeys(require __DIR__.'/../../lang/en/edge.php');
    $code = '';

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')) as $file) {
        $code .= $file->isFile() ? file_get_contents($file->getPathname()) : '';
    }

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../resources/views')) as $file) {
        $code .= $file->isFile() ? file_get_contents($file->getPathname()) : '';
    }

    preg_match_all("/brewless-filament::edge\.([a-z0-9_.]+)/", $code, $matches);

    // A key built from a prefix and a value (statuses., outcomes.) is checked by its prefix.
    $asked = array_filter(array_unique($matches[1]), fn (string $key): bool => ! str_ends_with($key, '.'));
    $prefixes = array_filter(array_unique($matches[1]), fn (string $key): bool => str_ends_with($key, '.'));

    expect(array_values(array_diff($asked, $english)))->toBe([]);

    foreach ($prefixes as $prefix) {
        expect(array_filter($english, fn (string $key): bool => str_starts_with($key, $prefix)))->not->toBeEmpty($prefix);
    }
});
