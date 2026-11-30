<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\SimplePosts;

use Brewless\Filament\Tests\Fixtures\Post;
use Brewless\Filament\Tests\Fixtures\Posts\PostResource;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Posts in modals on one page (a "simple" resource), where create and edit are actions. */
final class SimplePostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $slug = 'simple-posts';

    public static function form(Schema $schema): Schema
    {
        return PostResource::form($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('slug')])
            ->recordActions([EditAction::make(), ReplicateAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSimplePosts::route('/')];
    }
}
