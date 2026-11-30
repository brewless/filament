<?php

declare(strict_types=1);

namespace Brewless\Filament\Http;

use Closure;
use Filament\Http\Middleware\SetUpPanel;
use Filament\Notifications\Http\Middleware\InitializeNotificationMailbox;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

use function config;
use function is_string;
use function str_starts_with;

/**
 * Filament 5 puts its notification mailbox on every route of the application, not only on the
 * panel's: on every page it starts a session with a CSRF token and a mailbox address. A public
 * page then answers with a session cookie, and the edge never keeps a page with a cookie, so with
 * Filament installed not a single public page of the site could come from the edge.
 *
 * This takes Filament's place in the container and leaves the mailbox out where nobody can have a
 * notification waiting: a GET or HEAD from a visitor without a session cookie, on a route outside
 * every Filament panel, that is not a Livewire request. Everywhere else Filament's own middleware
 * runs as before, so notifications in the panel, after a login, and in Livewire components work as
 * they did.
 */
final class NotificationMailboxOnlyWhereNeeded extends InitializeNotificationMailbox
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::isGuestPublicPage($request)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    /** A first look at a public page: nothing to show, so nothing to keep. */
    public static function isGuestPublicPage(Request $request): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        $cookie = config('session.cookie');

        if (is_string($cookie) && $request->cookies->has($cookie)) {
            return false;
        }

        if (Livewire::isLivewireRequest()) {
            return false;
        }

        $route = $request->route();

        if (! $route instanceof Route) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, SetUpPanel::class)) {
                return false;
            }
        }

        return true;
    }
}
