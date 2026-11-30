<?php

declare(strict_types=1);

namespace Brewless\Filament\Contracts;

/**
 * A model whose pages are published to the edge when it is created, changed
 * or deleted through Filament. Give every address the record shows on: its
 * own page, the lists it appears in, the sitemap and the feed.
 *
 * On a change the plugin publishes the addresses from before the change as
 * well as after it, so the old address of a changed slug is emptied too.
 */
interface HasEdgeUrls
{
    /**
     * Paths starting with / or https:// URLs on one of the environment's own hostnames. Null is skipped,
     * the query is left off and the same address twice is sent once.
     *
     * @return array<array-key, string|null>
     */
    public function edgeUrls(): array;
}
