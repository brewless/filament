<?php

declare(strict_types=1);

namespace Brewless\Filament\Actions;

use Brewless\Laravel\Edge\Edge as EdgePaths;
use Brewless\Laravel\Edge\EdgeClient;
use Brewless\Laravel\Edge\EdgeException;
use Brewless\Laravel\Edge\EdgeRefused;
use Brewless\Laravel\Edge\EdgeUnavailable;
use Brewless\Laravel\Edge\EdgeUnreachable;
use Brewless\Laravel\Facades\Edge;
use Filament\Notifications\Notification;

/**
 * Publishes addresses now, for the actions: in parts of 100 (what one
 * request to Brewless takes), and says how it went in a notification, with
 * the id of each operation or what Brewless answered.
 */
final class SendToEdge
{
    /**
     * @param  list<string|null>  $urls
     * @return list<string> the ids of the operations
     */
    public static function now(array $urls, string $reason): array
    {
        $operations = [];

        try {
            $paths = EdgePaths::paths($urls);

            if ($paths === []) {
                Notification::make()->title(__('brewless-filament::edge.action.nothing'))->warning()->send();

                return [];
            }

            foreach (array_chunk($paths, EdgeClient::MAX_PATHS) as $part) {
                $operation = Edge::publishNow($part, $reason);

                if ($operation !== null) {
                    $operations[] = $operation;
                }
            }
        } catch (EdgeException $exception) {
            $title = match (true) {
                $exception instanceof EdgeUnavailable => 'unavailable',
                $exception instanceof EdgeUnreachable => 'unreachable',
                $exception instanceof EdgeRefused => 'refused',
                default => 'invalid',
            };

            Notification::make()
                ->title(__('brewless-filament::edge.action.'.$title))
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return $operations;
        }

        Notification::make()
            ->title(trans_choice('brewless-filament::edge.action.sent', count($paths), ['count' => count($paths)]))
            ->body(trans_choice('brewless-filament::edge.action.operations', count($operations), ['operations' => implode(', ', $operations)]))
            ->success()
            ->send();

        return $operations;
    }
}
