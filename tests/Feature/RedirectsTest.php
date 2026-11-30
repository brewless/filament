<?php

declare(strict_types=1);

use Brewless\Filament\Redirects\EdgeRedirect;
use Brewless\Filament\Redirects\Pages\ManageEdgeRedirects;
use Brewless\Filament\Redirects\SyncEdgeRedirects;
use Brewless\Filament\Tests\TestCase;
use Brewless\Laravel\Facades\Edge;
use Filament\Actions\Testing\TestAction;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Livewire\Livewire;

uses(TestCase::class);

function redirectsEdgeKey(): void
{
    config([
        'brewless.edge_publish.url' => 'https://acme.brewless.eu',
        'brewless.edge_publish.environment' => '01k9edgeenvironment00000001',
        'brewless.edge_publish.key' => 'a-key-for-tests',
    ]);
}

test('a redirect is added in the resource and the whole set goes to the edge', function (): void {
    $edge = Edge::fake();
    EdgeRedirect::query()->create(['from' => '/a', 'to' => '/b']);

    Livewire::test(ManageEdgeRedirects::class)
        ->callAction('create', ['from' => '/docs/*', 'to' => 'https://docs.example.com/', 'status' => 308])
        ->assertHasNoActionErrors();

    $edge->assertRedirects([
        ['from' => '/a', 'to' => '/b', 'status' => 301],
        ['from' => '/docs/*', 'to' => 'https://docs.example.com/', 'status' => 308],
    ]);
});

test('an edit and a delete send the set again', function (): void {
    $edge = Edge::fake();
    $redirect = EdgeRedirect::query()->create(['from' => '/old', 'to' => '/new']);
    $other = EdgeRedirect::query()->create(['from' => '/x', 'to' => '/y', 'status' => 302]);

    Livewire::test(ManageEdgeRedirects::class)->callAction(TestAction::make('edit')->table($redirect), ['to' => '/newer'])->assertHasNoActionErrors();
    $edge->assertRedirects(['/old' => '/newer', ['from' => '/x', 'to' => '/y', 'status' => 302]]);

    Livewire::test(ManageEdgeRedirects::class)->callAction(TestAction::make('delete')->table($other));
    $edge->assertRedirects(['/old' => '/newer']);

    Livewire::test(ManageEdgeRedirects::class)->selectTableRecords([$redirect->id])->callAction(TestAction::make('delete')->table()->bulk());
    $edge->assertRedirects([]);
});

test('the resource refuses what Brewless refuses', function (array $data, array $errors): void {
    Edge::fake();
    EdgeRedirect::query()->create(['from' => '/taken', 'to' => '/']);

    Livewire::test(ManageEdgeRedirects::class)
        ->callAction('create', [...['from' => '/fine', 'to' => '/also-fine', 'status' => 301], ...$data])
        ->assertHasActionErrors($errors);

    expect(EdgeRedirect::query()->count())->toBe(1);
})->with([
    'from without slash' => [['from' => 'old'], ['from']],
    'from protocol-relative' => [['from' => '//old'], ['from']],
    'from with a query' => [['from' => '/old?x=1'], ['from']],
    'from with a space' => [['from' => '/old page'], ['from']],
    'star in the middle' => [['from' => '/docs/*/old'], ['from']],
    'under /_ops' => [['from' => '/_ops/release'], ['from']],
    'under /.well-known' => [['from' => '/.well-known/*'], ['from']],
    'under /_brewless' => [['from' => '/_brewless'], ['from']],
    'from taken' => [['from' => '/taken'], ['from']],
    'to elsewhere over http' => [['to' => 'http://elsewhere.example/'], ['to']],
    'to protocol-relative' => [['to' => '//elsewhere.example/'], ['to']],
    'to with a space' => [['to' => '/new page'], ['to']],
    'status 303' => [['status' => 303], ['status']],
]);

test('the resource takes what Brewless takes', function (string $from, string $to, int $status): void {
    $edge = Edge::fake();

    Livewire::test(ManageEdgeRedirects::class)
        ->callAction('create', ['from' => $from, 'to' => $to, 'status' => $status])
        ->assertHasNoActionErrors();

    $edge->assertRedirects([['from' => $from, 'to' => $to, 'status' => $status]]);
})->with([
    ['/old', '/new', 301],
    ['/docs/*', 'https://docs.example.com/', 308],
    ['/opsroom', '/rooms/ops', 302],
    ['/blog/2024/*', '/archive/', 307],
]);

test('no more than 10,000 redirects', function (): void {
    Edge::fake();
    $now = now();

    foreach (array_chunk(range(1, EdgeRedirect::MAX), 1000) as $part) {
        EdgeRedirect::query()->insert(array_map(static fn (int $i): array => ['from' => '/r'.$i, 'to' => '/', 'status' => 301, 'created_at' => $now, 'updated_at' => $now], $part));
    }

    Livewire::test(ManageEdgeRedirects::class)
        ->callAction('create', ['from' => '/one-more', 'to' => '/', 'status' => 301])
        ->assertHasActionErrors(['from']);
});

test('a change queues one sync after the commit, which reads the set when it runs', function (): void {
    redirectsEdgeKey();
    Queue::fake();

    EdgeRedirect::query()->create(['from' => '/a', 'to' => '/b']);
    EdgeRedirect::query()->create(['from' => '/c', 'to' => '/d']);

    Queue::assertPushed(SyncEdgeRedirects::class, static fn (SyncEdgeRedirects $job): bool => $job->afterCommit === true);
    expect(new SyncEdgeRedirects)->toBeInstanceOf(ShouldBeUniqueUntilProcessing::class);
});

test('without the edge key nothing is queued', function (): void {
    Queue::fake();

    EdgeRedirect::query()->create(['from' => '/a', 'to' => '/b']);

    Queue::assertNothingPushed();
});

test('the sync job sends the set as it is when the job runs', function (): void {
    redirectsEdgeKey();
    Queue::fake();
    Http::fake(['acme.brewless.eu/*' => Http::response(['data' => ['operation' => '01k9operation0000000000001', 'status' => 'pending', 'redirects' => 2]], 202)]);
    EdgeRedirect::query()->create(['from' => '/a', 'to' => '/b']);
    $job = new SyncEdgeRedirects;
    EdgeRedirect::query()->create(['from' => '/c', 'to' => 'https://shop.example/d', 'status' => 308]);

    $job->withFakeQueueInteractions();
    app()->call([$job, 'handle']);

    $job->assertNotFailed();
    Http::assertSent(static fn (Request $request): bool => $request->method() === 'PUT'
        && $request->data() === ['redirects' => [['from' => '/a', 'to' => '/b', 'status' => 301], ['from' => '/c', 'to' => 'https://shop.example/d', 'status' => 308]]]);
});

test('the sync job tries again when Brewless is away and fails on a refusal', function (): void {
    redirectsEdgeKey();
    Queue::fake();
    Sleep::fake();
    Log::spy();
    Http::fake(['acme.brewless.eu/*' => Http::sequence()->push([], 503)->push([], 503)->push([], 503)->push([], 503)->push(['message' => 'No.'], 422)]);

    $job = (new SyncEdgeRedirects)->withFakeQueueInteractions();
    app()->call([$job, 'handle']);
    $job->assertReleased(delay: 10);

    $job = (new SyncEdgeRedirects)->withFakeQueueInteractions();
    app()->call([$job, 'handle']);
    $job->assertFailed();

    Log::shouldHaveReceived('warning')->once();
});

test('the command sends the set now', function (): void {
    $edge = Edge::fake();
    EdgeRedirect::query()->create(['from' => '/a', 'to' => '/b']);

    $this->artisan('brewless-filament:sync-redirects')
        ->expectsOutputToContain('1 rule: operation fake-operation-redirects-')
        ->assertSuccessful();

    $edge->assertRedirects(['/a' => '/b']);
});

test('the command without the edge key sends nothing and ends well', function (): void {
    Http::preventStrayRequests();

    $this->artisan('brewless-filament:sync-redirects')
        ->expectsOutputToContain('BREWLESS_EDGE_KEY')
        ->assertSuccessful();
});
