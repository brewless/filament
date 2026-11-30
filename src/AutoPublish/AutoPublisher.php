<?php

declare(strict_types=1);

namespace Brewless\Filament\AutoPublish;

use Brewless\Filament\BrewlessEdgePlugin;
use Brewless\Filament\Contracts\HasEdgeUrls;
use Brewless\Laravel\Edge\Edge as EdgePaths;
use Brewless\Laravel\Facades\Edge;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Publishes a record to the edge when Filament creates, changes or deletes
 * it, in a panel with BrewlessEdgePlugin and autoPublish on. Only for a
 * model that implements HasEdgeUrls.
 *
 * It listens to what Filament 5 itself announces, so no resource or page
 * needs code of its own:
 *
 * - `RecordCreated` and `RecordUpdated`, dispatched by the create and edit
 *   pages after the save, inside Filament's transaction;
 * - `ActionCalling` and `ActionCalled`, dispatched around every action, for
 *   the create, edit, replicate, delete, force-delete and restore actions
 *   and their bulk variants, wherever they are (a table, a modal, a
 *   relation manager);
 * - Livewire's `call` hook on an edit page, which runs before the page's
 *   method, with the record as it is in the database: the addresses from
 *   before the change are taken there.
 *
 * Edge::publish() queues the publish until the transaction has committed,
 * so a save never waits on Brewless. Anything that goes wrong here is
 * reported and swallowed: a save never fails because of the edge.
 *
 * One instance per request (scoped), so what it remembers never leaks into
 * the next request.
 */
final class AutoPublisher
{
    /**
     * The addresses of a record before it changed, by record.
     *
     * @var array<string, list<string|null>>
     */
    private array $before = [];

    /**
     * Records an action already published, so the page event that follows the action does not publish them again.
     *
     * @var array<int, true>
     */
    private array $handled = [];

    /** Whether the current panel publishes by itself. */
    public function enabled(): bool
    {
        return BrewlessEdgePlugin::current()?->shouldAutoPublish() === true;
    }

    /** Livewire is about to call a method on a component: on an edit page, take the record's addresses as they are now. */
    public function calling(object $component): void
    {
        if ($component instanceof EditRecord && $this->enabled()) {
            $this->guard(function () use ($component): void {
                $record = $component->getRecord();

                if ($record instanceof HasEdgeUrls) {
                    $this->remember($record);
                }
            });
        }
    }

    /** A create page saved a new record (Filament's `RecordCreated`). */
    public function created(?Model $record): void
    {
        $this->saved($record, 'created');
    }

    /** An edit page saved a record (Filament's `RecordUpdated`). */
    public function updated(?Model $record): void
    {
        $this->saved($record, 'updated');
    }

    /** Before an action runs (`ActionCalling`): the addresses of what it changes or deletes, while the records are still there. */
    public function actionCalling(?Action $action): void
    {
        if ($action === null || ! $this->enabled()) {
            return;
        }

        $this->guard(function () use ($action): void {
            if ($action instanceof EditAction || $action instanceof DeleteAction || $action instanceof ForceDeleteAction) {
                $record = $action->getRecord();

                if ($record instanceof Model && $record instanceof HasEdgeUrls) {
                    $this->remember($record);
                }
            }

            if ($action instanceof DeleteBulkAction || $action instanceof ForceDeleteBulkAction) {
                foreach ($this->selected($action) as $record) {
                    $this->remember($record);
                }
            }
        });
    }

    /** After an action ran (`ActionCalled`): publish what it changed, from before and after. */
    public function actionCalled(?Action $action): void
    {
        if ($action === null || ! $this->enabled()) {
            return;
        }

        $this->guard(function () use ($action): void {
            [$event, $records, $after] = match (true) {
                $action instanceof CreateAction => ['created', [$action->getRecord()], true],
                $action instanceof EditAction => ['updated', [$action->getRecord()], true],
                $action instanceof ReplicateAction => ['created', [$action->getReplica()], true],
                $action instanceof RestoreAction => ['restored', [$action->getRecord()], true],
                $action instanceof DeleteAction, $action instanceof ForceDeleteAction => ['deleted', [$action->getRecord()], false],
                $action instanceof RestoreBulkAction => ['restored', $this->selected($action), true],
                $action instanceof DeleteBulkAction, $action instanceof ForceDeleteBulkAction => ['deleted', array_keys($this->before), false],
                default => [null, [], false],
            };

            if ($event === null) {
                return;
            }

            $urls = [];

            foreach ($records as $record) {
                if (is_string($record)) {
                    $urls = [...$urls, ...($this->before[$record] ?? [])];
                    unset($this->before[$record]);

                    continue;
                }

                if (! $record instanceof Model || ! $record instanceof HasEdgeUrls) {
                    continue;
                }

                $this->handled[spl_object_id($record)] = true;
                $urls = [...$urls, ...$this->pull($record), ...($after ? $this->urls($record) : [])];
            }

            $this->publish($urls, $event);
        });
    }

    /**
     * @param  list<string|null>  $urls
     */
    public function publish(array $urls, string $event): void
    {
        $this->guard(static function () use ($urls, $event): void {
            if (EdgePaths::paths($urls) === [] || ! Edge::configured()) {
                return;
            }

            Edge::publish($urls, 'filament.'.$event);

            Notification::make()
                ->title(__('brewless-filament::edge.auto.sent'))
                ->success()
                ->send();
        });
    }

    private function saved(?Model $record, string $event): void
    {
        if ($record === null || isset($this->handled[spl_object_id($record)]) || ! $record instanceof HasEdgeUrls || ! $this->enabled()) {
            return;
        }

        $this->guard(function () use ($record, $event): void {
            $this->publish([...$this->pull($record), ...$this->urls($record)], $event);
        });
    }

    private function remember(Model&HasEdgeUrls $record): void
    {
        if ($record->exists) {
            $this->before[self::key($record)] ??= $this->urls($record);
        }
    }

    /**
     * The addresses remembered for this record from before the change, forgotten once taken.
     *
     * @return list<string|null>
     */
    private function pull(Model $record): array
    {
        $urls = $this->before[self::key($record)] ?? [];
        unset($this->before[self::key($record)]);

        return $urls;
    }

    /**
     * @return list<string|null>
     */
    private function urls(HasEdgeUrls $record): array
    {
        $urls = [];

        foreach ($record->edgeUrls() as $url) {
            $urls[] = is_string($url) ? $url : null;
        }

        return $urls;
    }

    /**
     * The selected records of a bulk action whose model has addresses.
     *
     * @return list<Model&HasEdgeUrls>
     */
    private function selected(Action $action): array
    {
        $query = $action->getSelectedRecordsQuery();

        if (! $query->getModel() instanceof HasEdgeUrls) {
            return [];
        }

        $records = [];

        foreach ($query->cursor() as $record) {
            if ($record instanceof Model && $record instanceof HasEdgeUrls) {
                $records[] = $record;
            }
        }

        return $records;
    }

    private static function key(Model $record): string
    {
        return $record::class.':'.(string) json_encode($record->getKey());
    }

    /**
     * Runs the work and reports what it throws, so a save never fails because of the edge.
     */
    private function guard(callable $work): void
    {
        try {
            $work();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
