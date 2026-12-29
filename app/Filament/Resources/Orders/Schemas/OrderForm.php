<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order summary')
                    ->columns(3)
                    ->schema([
                        TextInput::make('order_number')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('status')
                            ->options([
                                'pending' => 'Pending payment',
                                'paid' => 'Paid',
                                'crafting' => 'Crafting',
                                'shipped' => 'Shipped',
                                'delivered' => 'Delivered',
                                'cancelled' => 'Cancelled',
                                'refunded' => 'Refunded',
                            ])
                            ->default('pending')
                            ->required(),
                        TextInput::make('tracking_number')
                            ->placeholder('Courier tracking ID'),
                        TextInput::make('razorpay_order_id')
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('subtotal_paise')
                            ->label('Subtotal (paise)')
                            ->numeric()
                            ->required(),
                        TextInput::make('shipping_paise')
                            ->label('Shipping (paise)')
                            ->numeric()
                            ->default(0),
                        TextInput::make('total_paise')
                            ->label('Total (paise)')
                            ->numeric()
                            ->required(),
                        TextInput::make('currency')
                            ->default('INR'),
                    ]),

                Section::make('Customer & shipping')
                    ->columns(2)
                    ->schema([
                        TextInput::make('customer_name')->required(),
                        TextInput::make('customer_phone')->required(),
                        TextInput::make('customer_email')->email(),
                        TextInput::make('country')->default('IN'),
                        Textarea::make('shipping_address')
                            ->rows(2)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('city')->required(),
                        TextInput::make('state')->required(),
                        TextInput::make('pincode')->required(),
                        Textarea::make('notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Items')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->columns(4)
                            ->schema([
                                TextInput::make('product_name')->required(),
                                TextInput::make('sku')->required(),
                                TextInput::make('quantity')->numeric()->required(),
                                TextInput::make('unit_price_paise')->label('Unit (paise)')->numeric()->required(),
                                TextInput::make('line_total_paise')->label('Line total (paise)')->numeric()->required(),
                            ]),
                    ]),
            ]);
    }
}
