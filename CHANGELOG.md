# Changelog

Versions follow [semantic versioning](https://semver.org). Before 1.0 a
minor version may change the public API.

## 0.3.1 (2026-11-30)

- A test keeps the English and Dutch texts at the same keys and checks that the code asks only for texts the lang files have. The README says how to change a text or add a language.

## 0.3.0 (2026-11-30)

- **Public pages without a session.** Filament 5 puts its notification mailbox on every route, so every public page of an application with Filament started a session and answered with a cookie, and the edge kept none of them. The package now leaves the mailbox out for a GET or HEAD from a visitor without a session, outside every panel and outside Livewire (`Brewless\Filament\Http\NotificationMailboxOnlyWhereNeeded`, bound in place of Filament's middleware). Off with `brewless-filament.public_pages_without_session => false`. Found on the demo application.

## 0.2.0 (2026-11-30)

- **Instructions for AI agents.** A Laravel Boost guideline (`resources/boost/guidelines/core.md`) and a `brewless-filament` skill: Boost installs them into an application that uses this package, so a coding agent knows how `HasEdgeUrls`, the plugin, the actions, the redirects resource and `Edge::fake()` work, and what not to do (publish twice from an observer, keep two redirect lists).

## 0.1.0 (2026-11-30)

- First version, for Filament 5. `BrewlessEdgePlugin` with `autoPublish()`,
  `statusWidget()` and `redirectsResource()`. A model with `HasEdgeUrls` is
  published to the edge when it is created, changed (the addresses from
  before and after) or deleted in Filament, also by bulk delete.
  `PublishToEdgeAction` and `PublishToEdgeBulkAction` publish now.
  `EdgeStatusWidget` shows the status from `Edge::status()`. An optional
  redirects resource with its own table, synced to the edge after every
  change, and `brewless-filament:sync-redirects`. English and Dutch.
