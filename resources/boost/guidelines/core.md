## Brewless Edge for Filament

`brewless/filament` publishes Filament records to the Brewless edge: after a create, edit or delete in a Filament panel, the addresses the record shows on are emptied at bunny.net and asked again, so visitors get the new page without a release. It builds on `brewless/laravel`'s `Edge` facade and needs `edge.publish: true` in `brewless.yml` (the containers then get `BREWLESS_EDGE_KEY`). Without the key nothing is sent, also locally and in tests.

### Rules

- **A model takes part only through `Brewless\Filament\Contracts\HasEdgeUrls`.** Its `edgeUrls()` returns every address the record shows on: its own page, the lists and category pages it is in, `/`, `/sitemap.xml`, a feed. Paths start with `/`; a full `https://` URL only for another hostname of the same environment. Leave out query strings. When a new public page shows records of a model, add its address to that model's `edgeUrls()`.
- **Never publish from model events or observers for changes made in Filament.** The plugin already publishes on Filament's own events, with the addresses from before and after the change; a second publish in an observer doubles the work. Call `Edge::publish($record->edgeUrls(), 'reason')` yourself only for changes made outside Filament: commands, jobs, imports, `saveFormComponentOnly()`, and bulk actions of your own.
- **Publishing never blocks a save.** `Edge::publish()` queues after the commit. Do not call `Edge::publishNow()` in a save path; it is for the actions and commands only.
- **Filament would put a session on every page.** Filament 5 adds its notification mailbox to every route; this package leaves it out for a guest's first GET outside the panel, so public pages stay cookie-free and edge-cacheable. Do not add `@csrf`, `csrf_token()` or session writes to public pages, and do not turn `brewless-filament.public_pages_without_session` off without reason.
- **Only public pages.** A page that sets a cookie, keeps a session or is not `public` is never kept at the edge, so publishing a dashboard or account page does nothing useful.
- **Keep one list of redirects.** Use the plugin's redirects resource (`->redirectsResource()`) only when Filament is where redirects are managed. An application with `Route::redirect`, a table of its own or a CSV keeps that and sends it with `php artisan brewless:redirects`; never both.
- **In tests use `Edge::fake()`** and assert with `assertPublished([...])`, `assertNothingPublished()` or `assertRedirects(...)`; `->withStatus([...])` feeds the status widget.

Use the `brewless-filament` skill for the details, and the `brewless-*` skills of brewless/laravel for deploying and the edge cache.
