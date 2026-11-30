<?php

declare(strict_types=1);

use Brewless\Filament\Tests\Fixtures\Post;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\EditPost;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\ListPosts;
use Brewless\Filament\Tests\Fixtures\Tag;
use Brewless\Filament\Tests\Fixtures\Tags\Pages\ListTags;
use Brewless\Filament\Tests\TestCase;
use Brewless\Laravel\Facades\Edge;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;

uses(TestCase::class);

function edgeKey(): void
{
    config([
        'brewless.edge_publish.url' => 'https://acme.brewless.eu',
        'brewless.edge_publish.environment' => '01k9edgeenvironment00000001',
        'brewless.edge_publish.key' => 'a-key-for-tests',
    ]);
}

test('the action publishes the record now and shows the operation', function (): void {
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);
    $edge = Edge::fake();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->assertActionVisible('publishToEdge')
        ->callAction('publishToEdge')
        ->assertNotified(Notification::make()
            ->title('3 addresses sent to the edge')
            ->body('Operation fake-operation-1')
            ->success());

    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/hello', '/blog', '/sitemap.xml'] && $reason === 'filament.manual');
});

test('the action sends the request at once, signed', function (): void {
    edgeKey();
    Http::fake(['acme.brewless.eu/*' => Http::response(['data' => ['operation' => '01k9operation0000000000001', 'status' => 'pending', 'paths' => 3]], 202)]);
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);

    Livewire::test(ListPosts::class)
        ->callAction(TestAction::make('publishToEdge')->table($post))
        ->assertNotified('3 addresses sent to the edge');

    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://acme.brewless.eu/api/runtime/edge/publish'
        && $request->data() === ['paths' => ['/blog/hello', '/blog', '/sitemap.xml'], 'reason' => 'filament.manual']
        && $request->hasHeader('X-Brewless-Signature'));
});

test('the action says what went wrong', function (int $status, string $title): void {
    edgeKey();
    Sleep::fake();
    Http::fake(['acme.brewless.eu/*' => Http::response(['message' => 'No.'], $status)]);
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->callAction('publishToEdge')
        ->assertNotified($title);
})->with([
    'switched off' => [403, 'Publishing to the edge is not available'],
    'refused' => [422, 'Brewless refused to publish'],
    'unreachable' => [503, 'Brewless could not be reached'],
]);

test('the bulk action publishes every selected record now, in parts of 100', function (): void {
    $posts = collect(range(1, 120))->map(static fn (int $i): Post => Post::query()->create(['title' => 'Post '.$i, 'slug' => 'post-'.$i]));
    $edge = Edge::fake();

    Livewire::test(ListPosts::class)
        ->selectTableRecords($posts->pluck('id')->all())
        ->callAction(TestAction::make('publishToEdge')->table()->bulk())
        ->assertNotified(Notification::make()
            ->title('122 addresses sent to the edge')
            ->body('Operations fake-operation-1, fake-operation-2')
            ->success());

    $edge->assertPublished(['/blog/post-1', '/blog/post-120', '/blog', '/sitemap.xml']);
    $edge->assertPublished(static fn (array $paths): bool => count($paths) === 100);
    $edge->assertPublished(static fn (array $paths): bool => count($paths) === 22);
});

test('without the edge key the actions are hidden', function (): void {
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->assertActionHidden('publishToEdge');
    Livewire::test(ListPosts::class)
        ->assertActionHidden(TestAction::make('publishToEdge')->table($post))
        ->assertActionHidden(TestAction::make('publishToEdge')->table()->bulk());
});

test('the action is hidden for a record without HasEdgeUrls', function (): void {
    Edge::fake();
    $tag = Tag::query()->create(['name' => 'php']);

    Livewire::test(ListTags::class)->assertActionHidden(TestAction::make('publishToEdge')->table($tag));
});
