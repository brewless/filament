<?php

declare(strict_types=1);

namespace Brewless\Filament;

use Brewless\Filament\AutoPublish\AutoPublisher;
use Brewless\Filament\Http\NotificationMailboxOnlyWhereNeeded;
use Brewless\Filament\Redirects\SyncRedirectsCommand;
use Filament\Actions\Action;
use Filament\Actions\Events\ActionCalled;
use Filament\Actions\Events\ActionCalling;
use Filament\Notifications\Http\Middleware\InitializeNotificationMailbox;
use Filament\Resources\Events\RecordCreated;
use Filament\Resources\Events\RecordUpdated;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

use function Livewire\on;

final class BrewlessFilamentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request: what it remembers from before a change is never carried into the next one.
        $this->app->scoped(AutoPublisher::class);

        // Filament's notification mailbox only where a notification can be waiting, so public pages
        // keep no session and can come from the edge (see NotificationMailboxOnlyWhereNeeded).
        if (class_exists(InitializeNotificationMailbox::class) && config('brewless-filament.public_pages_without_session', true) !== false) {
            $this->app->bind(InitializeNotificationMailbox::class, NotificationMailboxOnlyWhereNeeded::class);
        }
    }

    public function boot(Dispatcher $events): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'brewless-filament');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'brewless-filament');

        $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/brewless-filament')], 'brewless-filament-translations');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'brewless-filament-migrations');

        $this->commands([SyncRedirectsCommand::class]);

        // Filament dispatches these by class name with the payload as arguments (the record, data and
        // page; or the action), not as objects; both forms are taken.
        $events->listen(RecordCreated::class, function (mixed ...$payload): void {
            $this->publisher()->created(self::record($payload, RecordCreated::class));
        });
        $events->listen(RecordUpdated::class, function (mixed ...$payload): void {
            $this->publisher()->updated(self::record($payload, RecordUpdated::class));
        });
        $events->listen(ActionCalling::class, function (mixed ...$payload): void {
            $this->publisher()->actionCalling(self::action($payload, ActionCalling::class));
        });
        $events->listen(ActionCalled::class, function (mixed ...$payload): void {
            $this->publisher()->actionCalled(self::action($payload, ActionCalled::class));
        });

        // Before Livewire calls a method on a component, with the record as it is in the database.
        on('call', function (object $component): void {
            $this->publisher()->calling($component);
        });
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @param  class-string<RecordCreated|RecordUpdated>  $event
     */
    private static function record(array $payload, string $event): ?Model
    {
        $first = $payload['record'] ?? reset($payload);

        if ($first instanceof $event) {
            return $first->getRecord();
        }

        return $first instanceof Model ? $first : null;
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @param  class-string<ActionCalling|ActionCalled>  $event
     */
    private static function action(array $payload, string $event): ?Action
    {
        $first = reset($payload);

        if ($first instanceof $event) {
            return $first->getAction();
        }

        return $first instanceof Action ? $first : null;
    }

    private function publisher(): AutoPublisher
    {
        return $this->app->make(AutoPublisher::class);
    }
}
