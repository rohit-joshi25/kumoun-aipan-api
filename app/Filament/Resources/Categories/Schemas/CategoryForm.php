<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Category details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create'
                                ? $set('slug', Str::slug((string) $state))
                                : null),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(140),
                        TextInput::make('short_title')
                            ->required()
                            ->maxLength(80),
                        Select::make('motif')
                            ->options([
                                'frame-chauk' => 'Frame Chauk',
                                'traditional-chauk' => 'Traditional Chauk',
                                'devotional-lotus' => 'Devotional Lotus',
                                'wall-clock' => 'Wall Clock',
                                'home-decor' => 'Home Decor',
                                'custom-gift' => 'Custom Gift',
                            ])
                            ->default('traditional-chauk')
                            ->required(),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->default(true),
                    ]),
                Section::make('Cover image')
                    ->schema([
                        FileUpload::make('image_path')
                            ->label('Category photo')
                            ->disk('public')
                            ->directory('artwork')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120),
                    ]),
            ]);
    }
}
