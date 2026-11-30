<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A model without HasEdgeUrls: never published.
 *
 * @property int $id
 * @property string $name
 */
final class Tag extends Model
{
    protected $guarded = [];
}
