<?php

declare(strict_types=1);

namespace Brewless\Filament\Redirects\Pages;

use Brewless\Filament\Redirects\EdgeRedirectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageEdgeRedirects extends ManageRecords
{
    protected static string $resource = EdgeRedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
