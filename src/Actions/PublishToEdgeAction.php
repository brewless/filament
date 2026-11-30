<?php

declare(strict_types=1);

namespace Brewless\Filament\Actions;

use Brewless\Filament\Contracts\HasEdgeUrls;
use Brewless\Laravel\Facades\Edge;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * "Publish to edge" for one record, as a header action on an edit or view
 * page or as a row action: publishes the record's addresses now and shows
 * the operation id or what went wrong. Hidden without the edge key and for
 * a record without HasEdgeUrls.
 */
final class PublishToEdgeAction extends Action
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
        $this->color('gray');
        $this->visible(static fn (?Model $record): bool => $record instanceof HasEdgeUrls && Edge::configured());
        $this->action(static function (?Model $record): void {
            if ($record instanceof HasEdgeUrls) {
                SendToEdge::now(array_values($record->edgeUrls()), 'filament.manual');
            }
        });
    }
}
