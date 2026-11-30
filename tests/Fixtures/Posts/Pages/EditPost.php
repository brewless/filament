<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Posts\Pages;

use Brewless\Filament\Actions\PublishToEdgeAction;
use Brewless\Filament\Tests\Fixtures\Posts\PostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [PublishToEdgeAction::make(), DeleteAction::make()];
    }
}
