<?php

declare(strict_types=1);

namespace Brewless\Filament\Widgets;

use Brewless\Laravel\Edge\EdgeException;
use Brewless\Laravel\Edge\EdgePublication;
use Brewless\Laravel\Edge\EdgeStatus;
use Brewless\Laravel\Facades\Edge;
use Filament\Widgets\Widget;

/**
 * Publishing to the edge on the dashboard: on or off, the last publish and
 * its counts, the number of redirects and the ten most recent addresses with
 * their outcome. Asks again every 60 seconds; Edge::status() keeps the answer
 * for 30 seconds, so a dashboard left open asks Brewless at most once a
 * minute. Without the edge key it says how to switch it on.
 */
final class EdgeStatusWidget extends Widget
{
    /** The most recent addresses shown. */
    public const int RECENT = 10;

    protected string $view = 'brewless-filament::widgets.edge-status';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 90;

    /** Seconds between two looks, never less than a minute. */
    public function getPollingInterval(): string
    {
        return '60s';
    }

    /**
     * @return array{configured: bool, status: EdgeStatus|null, recent: list<EdgePublication>, error: string|null}
     */
    protected function getViewData(): array
    {
        if (! Edge::configured()) {
            return ['configured' => false, 'status' => null, 'recent' => [], 'error' => null];
        }

        try {
            $status = Edge::status();
        } catch (EdgeException $exception) {
            return ['configured' => true, 'status' => null, 'recent' => [], 'error' => $exception->getMessage()];
        }

        return [
            'configured' => true,
            'status' => $status,
            'recent' => array_slice($status?->recent ?? [], 0, self::RECENT),
            'error' => null,
        ];
    }

    /** The badge colour of an outcome. */
    public static function color(?string $outcome): string
    {
        return match ($outcome) {
            EdgePublication::PUBLISHED => 'success',
            EdgePublication::REMOVED => 'gray',
            EdgePublication::NOT_KEPT => 'warning',
            EdgePublication::FAILED => 'danger',
            default => 'info',
        };
    }
}
