<?php

declare(strict_types=1);

namespace Brewless\Filament\Actions;

use Brewless\Filament\Contracts\HasEdgeUrls;
use Brewless\Laravel\Facades\Edge;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * "Publish to edge" for the selected rows of a table: publishes the
 * addresses of every selected record with HasEdgeUrls now, in parts of 100.
 * Hidden without the edge key.
 */
final class PublishToEdgeBulkAction extends BulkAction
{
    public static function getDefaultName(): ?string
    {
        return 'publishToEdge';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('brewless-filament::edge.action.label'));
        $this->icon(Heroicon::OutlinedCloudArrowUp);
        $this->visible(static fn (): bool => Edge::configured());
        $this->deselectRecordsAfterCompletion();
        $this->action(static function (Collection|LazyCollection $records): void {
            $urls = [];

            foreach ($records as $record) {
                if ($record instanceof HasEdgeUrls) {
                    $urls = [...$urls, ...array_values($record->edgeUrls())];
                }
            }

            SendToEdge::now($urls, 'filament.manual');
        });
    }
}
