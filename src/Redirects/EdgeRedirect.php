<?php

declare(strict_types=1);

namespace Brewless\Filament\Redirects;

use Illuminate\Database\Eloquent\Model;

/**
 * One redirect at the edge: `from` a path (a trailing `*` makes it a prefix
 * rule), `to` a path or an https:// address, `status` 301, 302, 307 or 308.
 * Every change sends the whole set to the edge again, from a queued job.
 *
 * @property int $id
 * @property string $from
 * @property string $to
 * @property int $status
 */
final class EdgeRedirect extends Model
{
    /** The most redirects the edge keeps for one environment. */
    public const int MAX = 10_000;

    /** The statuses the edge answers a redirect with. */
    public const array STATUSES = [301, 302, 307, 308];

    protected $table = 'edge_redirects';

    protected $fillable = ['from', 'to', 'status'];

    protected $attributes = ['status' => 301];

    /**
     * Every redirect, in the shape Edge::redirects() takes.
     *
     * @return list<array{from: string, to: string, status: int}>
     */
    public static function rules(): array
    {
        return self::query()
            ->orderBy('from')
            ->get(['from', 'to', 'status'])
            ->map(static fn (self $redirect): array => ['from' => $redirect->from, 'to' => $redirect->to, 'status' => $redirect->status])
            ->values()
            ->all();
    }

    protected static function booted(): void
    {
        self::saved(static fn () => SyncEdgeRedirects::schedule());
        self::deleted(static fn () => SyncEdgeRedirects::schedule());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => 'integer'];
    }
}
