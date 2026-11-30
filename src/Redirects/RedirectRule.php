<?php

declare(strict_types=1);

namespace Brewless\Filament\Redirects;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The checks on a redirect, the same as Brewless's own, so the resource
 * refuses what Brewless would refuse:
 *
 * - `from`: a path starting with / (not //), a `*` only at the end, no
 *   query, fragment or white space, at most 2,048 characters, and not under
 *   /_ops, /.well-known or /_brewless;
 * - `to`: a path starting with / (not //) or an https:// address, without
 *   white space, at most 2,048 characters. Brewless takes http:// too, but
 *   brewless/laravel sends https:// only, so it is refused here;
 * - `room`: fewer than 10,000 redirects so far.
 */
final readonly class RedirectRule implements ValidationRule
{
    public const string FROM = '/^\/(?!\/)[^\s?#*\x00-\x1f]*\*?$/';

    public const string RESERVED = '#^/(?:_ops|\.well-known|_brewless)(?:/|\*|$)#';

    public const string TO = '/^(?:\/(?!\/)|https:\/\/[a-z0-9.-]+(?::\d+)?(?:\/|$))[^\s\x00-\x1f]*$/i';

    private function __construct(private string $check) {}

    public static function from(): self
    {
        return new self('from');
    }

    public static function to(): self
    {
        return new self('to');
    }

    public static function room(): self
    {
        return new self('room');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $failure = match ($this->check) {
            'from' => match (true) {
                ! is_string($value) || strlen($value) > 2048 || preg_match(self::FROM, $value) !== 1 => 'from',
                preg_match(self::RESERVED, $value) === 1 => 'reserved',
                default => null,
            },
            'to' => ! is_string($value) || strlen($value) > 2048 || preg_match(self::TO, $value) !== 1 ? 'to' : null,
            default => EdgeRedirect::query()->count() >= EdgeRedirect::MAX ? 'too_many' : null,
        };

        if ($failure !== null) {
            $fail(__('brewless-filament::edge.redirects.validation.'.$failure, ['max' => number_format(EdgeRedirect::MAX)]));
        }
    }
}
