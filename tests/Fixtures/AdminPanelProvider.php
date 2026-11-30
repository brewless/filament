<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures;

use Brewless\Filament\BrewlessEdgePlugin;
use Brewless\Filament\Tests\Fixtures\Posts\PostResource;
use Brewless\Filament\Tests\Fixtures\SimplePosts\SimplePostResource;
use Brewless\Filament\Tests\Fixtures\Tags\TagResource;
use Filament\Panel;
use Filament\PanelProvider;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->default()
            ->resources([PostResource::class, SimplePostResource::class, TagResource::class])
            ->plugin(BrewlessEdgePlugin::make()->redirectsResource());
    }
}
