<?php

declare(strict_types=1);

namespace Brewless\Filament\Tests\Fixtures\Tags;

use Brewless\Filament\Actions\PublishToEdgeAction;
use Brewless\Filament\Tests\Fixtures\Tag;
use Brewless\Filament\Tests\Fixtures\Tags\Pages\EditTag;
use Brewless\Filament\Tests\Fixtures\Tags\Pages\ListTags;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class TagResource extends Resource
{
    protected static ?string $model = Tag::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('name')])
            ->recordActions([DeleteAction::make(), PublishToEdgeAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTags::route('/'),
            'edit' => EditTag::route('/{record}/edit'),
        ];
    }
}
