<?php

declare(strict_types=1);

namespace Brewless\Filament\Redirects;

use Brewless\Laravel\Edge\EdgeApi;
use Brewless\Laravel\Edge\EdgeException;
use Illuminate\Console\Command;

/**
 * Sends every redirect in `edge_redirects` to the edge now, replacing the
 * set there. For after an import, or as a release command. Without the edge
 * key nothing is sent and the command ends well.
 */
final class SyncRedirectsCommand extends Command
{
    protected $signature = 'brewless-filament:sync-redirects';

    protected $description = 'Send the redirects of the Filament redirects resource to the edge';

    public function handle(EdgeApi $edge): int
    {
        if (! $edge->configured()) {
            $this->components->warn('No redirects were sent: this environment has no edge key (BREWLESS_EDGE_KEY). Set `edge: { publish: true }` for it in brewless.yml and deploy.');

            return self::SUCCESS;
        }

        $rules = EdgeRedirect::rules();

        try {
            $operation = $edge->redirectsNow($rules);
        } catch (EdgeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Brewless replaces the redirects at the edge with '.count($rules).' '.(count($rules) === 1 ? 'rule' : 'rules').': operation '.$operation.'.');

        return self::SUCCESS;
    }
}
