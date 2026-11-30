<?php

declare(strict_types=1);

namespace Brewless\Filament\Redirects;

use BackedEnum;
use Brewless\Filament\Redirects\Pages\ManageEdgeRedirects;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The redirects at the edge, kept in the application's database
 * (`edge_redirects`): added with BrewlessEdgePlugin::redirectsResource().
 * Every change sends the whole set to the edge from a queued job.
 */
final class EdgeRedirectResource extends Resource
{
    protected static ?string $model = EdgeRedirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?string $slug = 'edge-redirects';

    public static function getModelLabel(): string
    {
        return __('brewless-filament::edge.redirects.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('brewless-filament::edge.redirects.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('brewless-filament::edge.redirects.navigation');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from')
                ->label(__('brewless-filament::edge.redirects.from'))
                ->helperText(__('brewless-filament::edge.redirects.from_help'))
                ->required()
                ->maxLength(2048)
                ->unique(ignoreRecord: true)
                ->rule(RedirectRule::from())
                ->rule(RedirectRule::room(), static fn (string $operation): bool => $operation === 'create'),
            TextInput::make('to')
                ->label(__('brewless-filament::edge.redirects.to'))
                ->helperText(__('brewless-filament::edge.redirects.to_help'))
                ->required()
                ->maxLength(2048)
                ->rule(RedirectRule::to()),
            Select::make('status')
                ->label(__('brewless-filament::edge.redirects.status'))
                ->options(self::statuses())
                ->default(301)
                ->required()
                ->in(EdgeRedirect::STATUSES)
                ->selectablePlaceholder(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from')->label(__('brewless-filament::edge.redirects.from'))->searchable()->sortable(),
                TextColumn::make('to')->label(__('brewless-filament::edge.redirects.to'))->searchable(),
                TextColumn::make('status')->label(__('brewless-filament::edge.redirects.status'))->badge()->sortable(),
            ])
            ->defaultSort('from')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                // Deleted one by one, so each delete is seen; the sync job is queued once while it waits.
                DeleteBulkAction::make()->fetchSelectedRecords(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEdgeRedirects::route('/'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function statuses(): array
    {
        $statuses = [];

        foreach (EdgeRedirect::STATUSES as $status) {
            $statuses[$status] = __('brewless-filament::edge.redirects.statuses.'.$status);
        }

        return $statuses;
    }
}
