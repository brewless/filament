<?php

declare(strict_types=1);

use Brewless\Filament\Actions\PublishToEdgeAction;
use Brewless\Filament\Actions\PublishToEdgeBulkAction;
use Brewless\Filament\BrewlessEdgePlugin;
use Brewless\Filament\Contracts\HasEdgeUrls;
use Brewless\Filament\Redirects\SyncEdgeRedirects;
use Symfony\Component\Yaml\Yaml;

/*
 * The guideline and skill Laravel Boost installs for an application that uses this package.
 */

const FILAMENT_BOOST_PATH = __DIR__.'/../../resources/boost';

test('the package ships a guideline and a skill where Laravel Boost looks for them', function (): void {
    expect(FILAMENT_BOOST_PATH.'/guidelines/core.md')->toBeFile()
        ->and(FILAMENT_BOOST_PATH.'/skills/brewless-filament/SKILL.md')->toBeFile();
});

test('the skill follows the Agent Skills format', function (): void {
    $content = (string) file_get_contents(FILAMENT_BOOST_PATH.'/skills/brewless-filament/SKILL.md');

    expect(preg_match('/\A---\R(.*?)\R---\R(.*)\z/s', $content, $matches))->toBe(1);

    $frontmatter = Yaml::parse($matches[1]);

    expect($frontmatter['name'] ?? null)->toBe('brewless-filament')
        ->and(strlen((string) ($frontmatter['description'] ?? '')))->toBeGreaterThan(50)->toBeLessThanOrEqual(1024)
        ->and(trim($matches[2]))->not->toBe('');
});

test('the guideline and skill only name classes, options and commands the package has', function (): void {
    $text = file_get_contents(FILAMENT_BOOST_PATH.'/guidelines/core.md').file_get_contents(FILAMENT_BOOST_PATH.'/skills/brewless-filament/SKILL.md');

    foreach (['BrewlessEdgePlugin', 'HasEdgeUrls', 'PublishToEdgeAction', 'PublishToEdgeBulkAction', 'SyncEdgeRedirects'] as $class) {
        expect(str_contains($text, $class))->toBeTrue();
    }

    foreach (['autoPublish', 'statusWidget', 'redirectsResource'] as $option) {
        expect(method_exists(BrewlessEdgePlugin::class, $option))->toBeTrue($option);
    }

    expect(interface_exists(HasEdgeUrls::class))->toBeTrue()
        ->and(class_exists(PublishToEdgeAction::class))->toBeTrue()
        ->and(class_exists(PublishToEdgeBulkAction::class))->toBeTrue()
        ->and(class_exists(SyncEdgeRedirects::class))->toBeTrue()
        ->and(str_contains((string) file_get_contents(__DIR__.'/../../src/Redirects/SyncRedirectsCommand.php'), 'brewless-filament:sync-redirects'))->toBeTrue()
        ->and(str_contains((string) file_get_contents(__DIR__.'/../../src/BrewlessFilamentServiceProvider.php'), 'brewless-filament-migrations'))->toBeTrue();
});
