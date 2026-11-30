<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Posts\Pages;

use Brewless\Filament\Tests\Fixtures\Posts\PostResource;
use Filament\Resources\Pages\ListRecords;

final class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;
}
