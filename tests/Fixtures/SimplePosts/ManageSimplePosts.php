<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\SimplePosts;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageSimplePosts extends ManageRecords
{
    protected static string $resource = SimplePostResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
