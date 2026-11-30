<?php

declare(strict_types=1);

use Brewless\Filament\BrewlessEdgePlugin;
use Brewless\Filament\Redirects\EdgeRedirectResource;
use Brewless\Filament\Tests\TestCase;
use Brewless\Filament\Widgets\EdgeStatusWidget;
use Brewless\Laravel\Facades\Edge;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;

uses(TestCase::class);

test('the widget shows the status of the environment', function (): void {
    Edge::fake()->withStatus([
        'publish' => true,
        'keep_pages' => true,
        'search' => false,
        'redirects' => 12,
        'waiting' => 1,
        'last' => ['at' => now()->subMinutes(5)->toIso8601String(), 'status' => 'succeeded', 'published' => 3, 'removed' => 1, 'not_kept' => 0, 'failed' => 2],
        'recent' => [
            ['path' => '/blog/new', 'outcome' => null, 'reason' => 'filament.created', 'at' => now()->toIso8601String()],
            ['path' => '/blog/old', 'outcome' => 'removed', 'reason' => 'filament.updated', 'at' => now()->toIso8601String()],
            ['path' => '/blog', 'outcome' => 'published', 'reason' => 'filament.updated', 'at' => now()->toIso8601String()],
            ['path' => '/account', 'outcome' => 'not_kept', 'reason' => null, 'at' => null],
            ['path' => '/feed', 'outcome' => 'failed', 'reason' => null, 'at' => null],
        ],
    ]);

    Livewire::test(EdgeStatusWidget::class)
        ->assertSee('On')
        ->assertSee('5 minutes ago')
        ->assertSee('3 published, 1 removed, 0 not kept, 2 failed')
        ->assertSee('12')
        ->assertSeeInOrder(['Waiting', '/blog/new', 'Removed', '/blog/old', 'Published', '/blog', 'Not kept', '/account', 'Failed', '/feed'])
        ->assertSeeHtml('wire:poll.60s');
});

test('the widget shows at most the ten most recent addresses', function (): void {
    Edge::fake()->withStatus([
        'publish' => true,
        'recent' => array_map(static fn (int $i): array => ['path' => '/page-'.$i.'-end', 'outcome' => 'published'], range(1, 20)),
    ]);

    Livewire::test(EdgeStatusWidget::class)
        ->assertSee('/page-10-end')
        ->assertDontSee('/page-11-end')
        ->assertSee('Not yet');
});

test('without the edge key the widget says how to switch it on', function (): void {
    Http::preventStrayRequests();

    Livewire::test(EdgeStatusWidget::class)
        ->assertSee('edge: { publish: true }')
        ->assertDontSee('Last publish');
});

test('when Brewless cannot be reached the widget says so', function (): void {
    config([
        'brewless.edge_publish.url' => 'https://acme.brewless.eu',
        'brewless.edge_publish.environment' => '01k9edgeenvironment00000001',
        'brewless.edge_publish.key' => 'a-key-for-tests',
    ]);
    Sleep::fake();
    Http::fake(['acme.brewless.eu/*' => Http::response([], 503)]);

    Livewire::test(EdgeStatusWidget::class)
        ->assertSee('The status could not be read from Brewless.')
        ->assertDontSee('a-key-for-tests');
});

test('the widget speaks Dutch', function (): void {
    app()->setLocale('nl');
    Edge::fake()->withStatus(['publish' => false]);

    Livewire::test(EdgeStatusWidget::class)->assertSee('Uit')->assertSee('Nog niets gepubliceerd.');
});

test('the plugin puts the widget and the redirects resource on the panel only when asked', function (): void {
    $admin = Filament::getPanel('admin');
    $quiet = Filament::getPanel('quiet');

    expect($admin->getWidgets())->toContain(EdgeStatusWidget::class)
        ->and($admin->getResources())->toContain(EdgeRedirectResource::class)
        ->and($quiet->getWidgets())->not->toContain(EdgeStatusWidget::class)
        ->and($quiet->getResources())->not->toContain(EdgeRedirectResource::class)
        ->and($admin->getPlugin(BrewlessEdgePlugin::ID))->toBeInstanceOf(BrewlessEdgePlugin::class);
});
