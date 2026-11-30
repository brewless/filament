<?php

declare(strict_types=1);

namespace Brewless\Filament\Redirects;

use Brewless\Laravel\Edge\EdgeApi;
use Brewless\Laravel\Edge\EdgeException;
use Brewless\Laravel\Edge\EdgeUnavailable;
use Brewless\Laravel\Edge\EdgeUnreachable;
use Brewless\Laravel\Facades\Edge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Psr\Log\LoggerInterface;

/**
 * Sends every redirect in `edge_redirects` to the edge, from the queue, after
 * the transaction that changed them committed.
 *
 * The rules are read when the job runs, not when it is queued: the set the
 * edge gets is always the latest, also when two jobs run out of order. While
 * one waits in the queue, another is not queued (unique until it starts), so
 * deleting fifty redirects at once sends the set once or twice, not fifty
 * times.
 *
 * Tried again like brewless/laravel's own jobs: Brewless away or busy is
 * tried again later; a refusal is logged as a warning and fails the job.
 */
final class SyncEdgeRedirects implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 5;

    public function __construct()
    {
        $this->afterCommit();
    }

    /** Queue a sync when the environment publishes to the edge; otherwise do nothing. */
    public static function schedule(): void
    {
        if (Edge::configured()) {
            self::dispatch();
        }
    }

    /**
     * Seconds before each next try.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(EdgeApi $edge, LoggerInterface $log): void
    {
        $rules = EdgeRedirect::rules();

        try {
            $edge->redirectsNow($rules);
        } catch (EdgeUnreachable $exception) {
            if ($this->attempts() >= $this->tries) {
                throw $exception;
            }

            $backoff = $this->backoff();
            $this->release($backoff[$this->attempts() - 1] ?? end($backoff));
        } catch (EdgeUnavailable $exception) {
            if ($exception->switchedOff) {
                $this->refused($exception, $log, count($rules));
            }
        } catch (EdgeException $exception) {
            $this->refused($exception, $log, count($rules));
        }
    }

    private function refused(EdgeException $exception, LoggerInterface $log, int $count): void
    {
        $log->warning($exception->getMessage(), ['redirects' => $count]);

        $this->fail($exception);
    }
}
