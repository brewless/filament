<?php

declare(strict_types=1);

namespace Brewless\Filament;

use Brewless\Filament\Redirects\EdgeRedirectResource;
use Brewless\Filament\Widgets\EdgeStatusWidget;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;

/**
 * Brewless Edge on a Filament panel:
 *
 *     ->plugin(BrewlessEdgePlugin::make())
 *
 * Publishes a record whose model implements HasEdgeUrls when it is created,
 * changed or deleted in this panel, shows the publishing status on the
 * dashboard, and, when asked, adds a resource for the redirects at the edge.
 */
final class BrewlessEdgePlugin implements Plugin
{
    public const string ID = 'brewless-edge';

    private bool $autoPublish = true;

    private bool $statusWidget = true;

    private bool $redirectsResource = false;

    public static function make(): self
    {
        return new self;
    }

    /** The plugin of the current panel; null when that panel does not use it. */
    public static function current(): ?self
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null || ! $panel->hasPlugin(self::ID)) {
            return null;
        }

        $plugin = $panel->getPlugin(self::ID);

        return $plugin instanceof self ? $plugin : null;
    }

    public function getId(): string
    {
        return self::ID;
    }

    /** Publish a record with HasEdgeUrls when it is created, changed or deleted in this panel (on by default). */
    public function autoPublish(bool $condition = true): self
    {
        $this->autoPublish = $condition;

        return $this;
    }

    /** Show the publishing status on the panel's dashboard (on by default). */
    public function statusWidget(bool $condition = true): self
    {
        $this->statusWidget = $condition;

        return $this;
    }

    /** Add the resource that keeps the redirects at the edge (off by default; needs the migration). */
    public function redirectsResource(bool $condition = true): self
    {
        $this->redirectsResource = $condition;

        return $this;
    }

    public function shouldAutoPublish(): bool
    {
        return $this->autoPublish;
    }

    public function hasStatusWidget(): bool
    {
        return $this->statusWidget;
    }

    public function hasRedirectsResource(): bool
    {
        return $this->redirectsResource;
    }

    public function register(Panel $panel): void
    {
        if ($this->statusWidget) {
            $panel->widgets([EdgeStatusWidget::class]);
        }

        if ($this->redirectsResource) {
            $panel->resources([EdgeRedirectResource::class]);
        }
    }

    public function boot(Panel $panel): void {}
}
