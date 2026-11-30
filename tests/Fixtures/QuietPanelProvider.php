<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures;

use Brewless\Filament\BrewlessEdgePlugin;
use Brewless\Filament\Tests\Fixtures\Posts\PostResource;
use Filament\Panel;
use Filament\PanelProvider;

/** A panel whose plugin does not publish by itself. */
final class QuietPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('quiet')
            ->path('quiet')
            ->resources([PostResource::class])
            ->plugin(BrewlessEdgePlugin::make()->autoPublish(false)->statusWidget(false));
    }
}
