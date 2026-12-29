<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enquiry details')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->options([
                                'product' => 'Product Enquiry',
                                'custom_order' => 'Custom Order',
                                'contact' => 'General Contact',
                            ])
                            ->required(),
                        Select::make('status')
                            ->options([
                                'new' => 'New',
                                'contacted' => 'Contacted',
                                'confirmed' => 'Confirmed',
                                'completed' => 'Completed',
                                'archived' => 'Archived',
                            ])
                            ->default('new')
                            ->required(),
                        TextInput::make('customer_name')
                            ->required(),
                        TextInput::make('contact')
                            ->label('Phone / Email')
                            ->required(),
                        Select::make('product_id')
                            ->label('Linked product')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('product_type'),
                        TextInput::make('preferred_size'),
                        TextInput::make('quantity')
                            ->numeric(),
                        TextInput::make('subject')
                            ->columnSpanFull(),
                        Textarea::make('customisation_notes')
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('message')
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make('admin_notes')
                            ->label('Internal studio notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
