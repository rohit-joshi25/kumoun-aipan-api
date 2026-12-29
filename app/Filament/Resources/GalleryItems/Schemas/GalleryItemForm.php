<?php

namespace App\Filament\Resources\GalleryItems\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Gallery photo')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160),
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('aspect')
                            ->options([
                                'wide' => 'Wide (4:3)',
                                'tall' => 'Tall (3:4)',
                                'square' => 'Square (1:1)',
                            ])
                            ->default('wide')
                            ->required(),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('caption')
                            ->rows(2)
                            ->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label('Photo')
                            ->disk('public')
                            ->directory('artwork')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('alt')
                            ->label('Alt text')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
                    ]),
            ]);
    }
}
