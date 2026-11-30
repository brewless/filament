<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Posts;

use Brewless\Filament\Actions\PublishToEdgeAction;
use Brewless\Filament\Actions\PublishToEdgeBulkAction;
use Brewless\Filament\Tests\Fixtures\Post;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\CreatePost;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\EditPost;
use Brewless\Filament\Tests\Fixtures\Posts\Pages\ListPosts;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

final class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required(),
            TextInput::make('slug')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('title'), TextColumn::make('slug')])
            ->filters([TrashedFilter::make()])
            ->recordActions([
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
                PublishToEdgeAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
                PublishToEdgeBulkAction::make(),
            ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
