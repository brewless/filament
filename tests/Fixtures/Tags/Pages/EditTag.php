<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Tags\Pages;

use Brewless\Filament\Tests\Fixtures\Tags\TagResource;
use Filament\Resources\Pages\EditRecord;

final class EditTag extends EditRecord
{
    protected static string $resource = TagResource::class;
}
