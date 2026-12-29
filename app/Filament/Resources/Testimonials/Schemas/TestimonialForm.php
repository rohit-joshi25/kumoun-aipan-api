<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Verified customer review')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('location')
                            ->placeholder('e.g. Dehradun / Mumbai')
                            ->maxLength(120),
                        TextInput::make('product_name')
                            ->label('Product ordered')
                            ->maxLength(160),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('quote')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('is_approved')
                            ->label('Approved (visible on website)')
                            ->default(false),
                    ]),
            ]);
    }
}
