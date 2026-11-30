# Changelog

Versions follow [semantic versioning](https://semver.org). Before 1.0 a
minor version may change the public API.

## 0.1.0 (unreleased)

- First version, for Filament 5. `BrewlessEdgePlugin` with `autoPublish()`,
  `statusWidget()` and `redirectsResource()`. A model with `HasEdgeUrls` is
  published to the edge when it is created, changed (the addresses from
  before and after) or deleted in Filament, also by bulk delete.
  `PublishToEdgeAction` and `PublishToEdgeBulkAction` publish now.
  `EdgeStatusWidget` shows the status from `Edge::status()`. An optional
  redirects resource with its own table, synced to the edge after every
  change, and `brewless-filament:sync-redirects`. English and Dutch.
