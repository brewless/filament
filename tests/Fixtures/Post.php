<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures;

use Brewless\Filament\Contracts\HasEdgeUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 */
final class Post extends Model implements HasEdgeUrls
{
    use SoftDeletes;

    protected $guarded = [];

    public function edgeUrls(): array
    {
        return ['/blog/'.$this->slug, '/blog', '/sitemap.xml'];
    }
}
