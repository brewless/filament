---
name: brewless-filament
description: "Publishes Filament records to the Brewless edge with brewless/filament: registering BrewlessEdgePlugin, making a model publish its pages with HasEdgeUrls, the Publish to edge actions, the status widget, the redirects resource, testing with Edge::fake(), and why a change does not show at the edge. Use when adding or changing a Filament resource for public content, when a saved record still shows the old page, or when setting up Brewless Edge in a Filament panel."
license: MIT
metadata:
  author: brewless
---

# Publishing Filament records to the edge

Brewless keeps the public pages of a Laravel application at bunny.net, so the serverless container can sleep. A page changed in Filament would otherwise wait for the next release or for its cache time. `brewless/filament` publishes it right after the save. Docs: https://docs.brewless.eu/running/edge-publishing

## Set up

1. `brewless.yml`, the environment's edge: `publish: true` (and `keep_pages: true` to also keep the page in the storage zone). Deploy once; the containers then get `BREWLESS_EDGE_KEY`.
2. Register the plugin on the panel:

```php
use Brewless\Filament\BrewlessEdgePlugin;

$panel->plugin(
    BrewlessEdgePlugin::make()
        ->autoPublish(true)         // publish on create, edit and delete in this panel
        ->statusWidget(true)        // the status widget on the dashboard
        ->redirectsResource(false), // the redirects resource, see below
);
```

3. Let each public model say where it shows:

```php
use Brewless\Filament\Contracts\HasEdgeUrls;

final class Post extends Model implements HasEdgeUrls
{
    public function edgeUrls(): array
    {
        return [
            route('posts.show', $this, false),  // /blog/{slug}
            route('posts.index', [], false),    // /blog
            '/',
            '/sitemap.xml',
        ];
    }
}
```

`null` entries are skipped. A path is published on every hostname of the environment; a full `https://` URL only on its own hostname, which must be one of the environment's.

## What happens on a save

| In Filament | Addresses published | Reason |
| --- | --- | --- |
| Create page, `CreateAction`, `ReplicateAction` | after | `filament.created` |
| Edit page, `EditAction` | before and after | `filament.updated` |
| `DeleteAction`, `ForceDeleteAction`, the bulk versions | before | `filament.deleted` |
| `RestoreAction`, `RestoreBulkAction` | after | `filament.restored` |

"Before and after" is why a changed slug works: the old address is emptied at the edge and then answers what the application answers now (a 404 or a redirect), the new one gets the new page.

Brewless then, per address: takes the page out of the storage zone, purges it at bunny.net, asks it once through the edge, and keeps it when it may be shared. A 404, 410 or redirect is removed. Several saves within a minute become one operation. The console shows the result under **Publishing to the edge**, and so does the status widget.

## Actions

```php
use Brewless\Filament\Actions\PublishToEdgeAction;
use Brewless\Filament\Actions\PublishToEdgeBulkAction;

protected function getHeaderActions(): array
{
    return [PublishToEdgeAction::make()];          // on an edit or view page
}

->toolbarActions([PublishToEdgeBulkAction::make()])  // in a table
```

They send at once and show the operation id or Brewless's answer. Both are hidden without `BREWLESS_EDGE_KEY`.

## Redirects

Only when redirects are managed in Filament. Otherwise keep the existing list and send it with `php artisan brewless:redirects --from=redirects.csv` (brewless/laravel) as a release command.

```bash
php artisan vendor:publish --tag=brewless-filament-migrations
php artisan migrate
```

Then `->redirectsResource()` on the plugin. Every change sends the whole set (`SyncEdgeRedirects`, queued; it reads the table when it runs). `php artisan brewless-filament:sync-redirects` sends it by hand. The rules match Brewless's: `from` starts with `/`, `*` only at the end, never under `/_ops`, `/.well-known` or `/_brewless`; `to` is a path or an `https://` address; status 301, 302, 307 or 308; at most 10,000.

## Testing

```php
use Brewless\Laravel\Facades\Edge;

$edge = Edge::fake();

Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
    ->fillForm(['slug' => 'hello-world'])
    ->call('save');

$edge->assertPublished(['/blog/hello', '/blog/hello-world']);
```

`Edge::fake()->withStatus([...])` feeds the widget. Without the fake and without the key nothing is sent, so other tests keep passing.

## A change does not show at the edge

- **No key.** `config('brewless.edge_publish.key')` is empty: `edge.publish: true` is missing in `brewless.yml`, or the environment was not deployed since. Locally this is expected.
- **The model does not implement `HasEdgeUrls`,** or `edgeUrls()` misses the address that was looked at (a list page, a category page).
- **Changed outside Filament** (a command, an import, `saveFormComponentOnly()`): call `Edge::publish($record->edgeUrls(), 'reason')` there.
- **The queue does not run** where the save happened: `Edge::publish()` is a queued job.
- **The page cannot be kept.** It sets a cookie or a session, or its `Cache-Control` is not `public`. `php artisan brewless:sleep --path=/blog/hello` says why.
- **Brewless refused it.** The status widget and the console show the outcome per address: `failed` (no answer, or a hostname that is not the environment's) or `not_kept`.
