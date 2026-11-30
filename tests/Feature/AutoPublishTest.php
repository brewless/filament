<?php

declare(strict_types=1);

use Brewless\Filament\Tests\Fixtures\Post;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\CreatePost;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\EditPost;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\ListPosts;
use Brewless\Filament\Tests\Fixtures\SimplePosts\ManageSimplePosts;
use Brewless\Filament\Tests\Fixtures\Tag;
use Brewless\Filament\Tests\Fixtures\Tags\Pages\EditTag;
use Brewless\Filament\Tests\Fixtures\Tags\Pages\ListTags;
use Brewless\Filament\Tests\TestCase;
use Brewless\Laravel\Edge\EdgeApi;
use Brewless\Laravel\Edge\EdgeException;
use Brewless\Laravel\Edge\EdgeStatus;
use Brewless\Laravel\Edge\PublishToEdge;
use Brewless\Laravel\Facades\Edge;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(TestCase::class);

test('a record created on its page is published', function (): void {
    $edge = Edge::fake();

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Hello', 'slug' => 'hello'])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified(__('brewless-filament::edge.auto.sent'));

    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/hello', '/blog', '/sitemap.xml'] && $reason === 'filament.created');
});

test('a changed record publishes its addresses from before and after the change', function (): void {
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);
    $edge = Edge::fake();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['slug' => 'hello-world'])
        ->call('save')
        ->assertHasNoFormErrors();

    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/hello', '/blog', '/sitemap.xml', '/blog/hello-world'] && $reason === 'filament.updated');
    expect($post->refresh()->slug)->toBe('hello-world');
});

test('a second save on the same page takes the addresses from before that save', function (): void {
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'one']);
    $edge = Edge::fake();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['slug' => 'two'])
        ->call('save')
        ->fillForm(['slug' => 'three'])
        ->call('save');

    $edge->assertPublished(static fn (array $paths): bool => $paths === ['/blog/one', '/blog', '/sitemap.xml', '/blog/two']);
    $edge->assertPublished(static fn (array $paths): bool => $paths === ['/blog/two', '/blog', '/sitemap.xml', '/blog/three']);
});

test('a record deleted on its page is published, so the old copy leaves the edge', function (): void {
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);
    $edge = Edge::fake();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->callAction('delete');

    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/hello', '/blog', '/sitemap.xml'] && $reason === 'filament.deleted');
    expect(Post::query()->count())->toBe(0);
});

test('the create, edit and replicate actions of a simple resource publish', function (): void {
    $edge = Edge::fake();

    Livewire::test(ManageSimplePosts::class)->callAction('create', ['title' => 'New', 'slug' => 'new'])->assertHasNoActionErrors();
    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/new', '/blog', '/sitemap.xml'] && $reason === 'filament.created');

    $post = Post::query()->sole();

    Livewire::test(ManageSimplePosts::class)->callAction(TestAction::make('edit')->table($post), ['slug' => 'newer'])->assertHasNoActionErrors();
    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/new', '/blog', '/sitemap.xml', '/blog/newer'] && $reason === 'filament.updated');

    Livewire::test(ManageSimplePosts::class)->callAction(TestAction::make('replicate')->table($post->refresh()))->assertHasNoActionErrors();
    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/newer', '/blog', '/sitemap.xml'] && $reason === 'filament.created');

    expect(Post::query()->count())->toBe(2);
});

test('an action publishes once, not again for the page event Filament sends after it', function (): void {
    config([
        'brewless.edge_publish.url' => 'https://acme.brewless.eu',
        'brewless.edge_publish.environment' => '01k9edgeenvironment00000001',
        'brewless.edge_publish.key' => 'a-key-for-tests',
    ]);
    Queue::fake();

    Livewire::test(ManageSimplePosts::class)->callAction('create', ['title' => 'New', 'slug' => 'new']);

    Queue::assertPushed(PublishToEdge::class, 1);
});

test('the delete, restore and force delete actions in a table publish', function (): void {
    $post = Post::query()->create(['title' => 'Hello', 'slug' => 'hello']);
    $edge = Edge::fake();

    Livewire::test(ListPosts::class)->callAction(TestAction::make('delete')->table($post));
    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/hello', '/blog', '/sitemap.xml'] && $reason === 'filament.deleted');
    expect(Post::query()->count())->toBe(0);

    Livewire::test(ListPosts::class)->filterTable('trashed', false)->callAction(TestAction::make('restore')->table($post));
    $edge->assertPublished(static fn (array $paths, ?string $reason): bool => $paths === ['/blog/hello', '/blog', '/sitemap.xml'] && $reason === 'filament.restored');
    expect(Post::query()->count())->toBe(1);

    Livewire::test(ListPosts::class)->callAction(TestAction::make('delete')->table($post));
    Livewire::test(ListPosts::class)->filterTable('trashed', false)->callAction(TestAction::make('forceDelete')->table($post));
    expect(Post::withTrashed()->count())->toBe(0);
});

test('a bulk delete publishes every deleted record', function (): void {
    $posts = collect(['one', 'two', 'three'])->map(static fn (string $slug): Post => Post::query()->create(['title' => $slug, 'slug' => $slug]));
    $edge = Edge::fake();

    Livewire::test(ListPosts::class)
        ->selectTableRecords($posts->take(2)->pluck('id')->all())
        ->callAction(TestAction::make('delete')->table()->bulk());

    $edge->assertPublished(['/blog/one', '/blog/two', '/blog', '/sitemap.xml']);
    $edge->assertNotPublished('/blog/three');
    expect(Post::query()->count())->toBe(1);
});

test('a model without HasEdgeUrls is never published', function (): void {
    $tag = Tag::query()->create(['name' => 'php']);
    $other = Tag::query()->create(['name' => 'laravel']);
    $edge = Edge::fake();

    Livewire::test(EditTag::class, ['record' => $tag->getRouteKey()])->fillForm(['name' => 'PHP'])->call('save');
    Livewire::test(ListTags::class)->callAction(TestAction::make('delete')->table($tag));
    Livewire::test(ListTags::class)->selectTableRecords([$other->id])->callAction(TestAction::make('delete')->table()->bulk());

    $edge->assertNothingPublished();
    expect(Tag::query()->count())->toBe(0);
});

test('a panel with autoPublish off publishes nothing', function (): void {
    Filament::setCurrentPanel('quiet');
    $edge = Edge::fake();

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Hello', 'slug' => 'hello'])
        ->call('create')
        ->assertNotNotified(__('brewless-filament::edge.auto.sent'));

    $edge->assertNothingPublished();
    expect(Post::query()->count())->toBe(1);
});

test('without the edge key nothing is queued and no notification is shown', function (): void {
    Queue::fake();

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Hello', 'slug' => 'hello'])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotNotified(__('brewless-filament::edge.auto.sent'));

    Queue::assertNothingPushed();
});

test('a publish queues a job that waits for the commit, so a save never waits on Brewless', function (): void {
    config([
        'brewless.edge_publish.url' => 'https://acme.brewless.eu',
        'brewless.edge_publish.environment' => '01k9edgeenvironment00000001',
        'brewless.edge_publish.key' => 'a-key-for-tests',
    ]);
    Queue::fake();
    Http::preventStrayRequests();

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Hello', 'slug' => 'hello'])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified(__('brewless-filament::edge.auto.sent'));

    Queue::assertPushed(PublishToEdge::class, static fn (PublishToEdge $job): bool => $job->paths === ['/blog/hello', '/blog', '/sitemap.xml'] && $job->afterCommit === true);
});

test('a save never fails because of the edge', function (): void {
    Exceptions::fake();
    app()->instance(EdgeApi::class, new class implements EdgeApi
    {
        public function configured(): bool
        {
            return true;
        }

        public function publish(string|array $paths, ?string $reason = null): void
        {
            throw new EdgeException('the edge broke');
        }

        public function publishNow(string|array $paths, ?string $reason = null): ?string
        {
            throw new EdgeException('the edge broke');
        }

        public function redirects(array $rules): void {}

        public function redirectsNow(array $rules): ?string
        {
            return null;
        }

        public function status(): ?EdgeStatus
        {
            return null;
        }
    });
    Edge::clearResolvedInstances();

    Livewire::test(CreatePost::class)
        ->fillForm(['title' => 'Hello', 'slug' => 'hello'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Post::query()->where('slug', 'hello')->exists())->toBeTrue();
    Exceptions::assertReported(static fn (EdgeException $exception): bool => $exception->getMessage() === 'the edge broke');
});
