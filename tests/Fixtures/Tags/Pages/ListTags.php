<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Tags\Pages;

use Brewless\Filament\Tests\Fixtures\Tags\TagResource;
use Filament\Resources\Pages\ListRecords;

final class ListTags extends ListRecords
{
    protected static string $resource = TagResource::class;
}
