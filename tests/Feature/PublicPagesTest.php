<?php

declare(strict_types=1);

use Brewless\Filament\Http\NotificationMailboxOnlyWhereNeeded;
use Brewless\Filament\Tests\TestCase;
use Filament\Http\Middleware\SetUpPanel;
use Filament\Notifications\Http\Middleware\InitializeNotificationMailbox;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

uses(TestCase::class);

/*
 * Filament 5 puts its notification mailbox on every route. Without help, every public page of an
 * application with Filament would start a session, and the edge keeps no page with a cookie.
 */

beforeEach(function (): void {
    // A logout makes Filament give the session a new mailbox; the test starts from no session at all.
    Auth::logout();
    session()->flush();

    Route::middleware('web')->get('/public-page', fn () => 'A public page')->name('public-page');
});

test('the package takes the place of Filament\'s notification mailbox middleware', function (): void {
    expect(app(InitializeNotificationMailbox::class))->toBeInstanceOf(NotificationMailboxOnlyWhereNeeded::class);
});

test('a first visit to a public page puts nothing of Filament in the session', function (): void {
    $this->get('/public-page')->assertOk();

    // An empty session is what lets brewless/laravel send the page without a cookie on Brewless.
    expect(session()->has('filament'))->toBeFalse()
        ->and(array_diff(array_keys(session()->all()), ['_token', '_previous', '_flash']))->toBe([]);
});

test('a visitor who already has a session keeps Filament\'s mailbox, so a notification can still reach them', function (): void {
    $this->withCookie(config('session.cookie'), 'an-existing-session')
        ->get('/public-page')
        ->assertOk();

    expect(session()->has('filament.notifications.mailbox'))->toBeTrue();
});

test('a panel route keeps the mailbox, also for a first visit', function (): void {
    Route::middleware(['web', SetUpPanel::class.':admin'])->get('/admin/some-page', fn () => 'panel');

    $this->get('/admin/some-page')->assertOk();

    expect(session()->has('filament.notifications.mailbox'))->toBeTrue();
});

test('a form post keeps the mailbox', function (): void {
    Route::middleware('web')->post('/public-form', fn () => 'sent');

    $this->withoutMiddleware(PreventRequestForgery::class)->post('/public-form')->assertOk();

    expect(session()->has('filament.notifications.mailbox'))->toBeTrue();
});
