<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Posts\Pages;

use Brewless\Filament\Tests\Fixtures\Posts\PostResource;
use Filament\Resources\Pages\CreateRecord;

final class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;
}
