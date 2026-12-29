<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Payment audit')
                    ->columns(2)
                    ->schema([
                        TextInput::make('provider')->disabled(),
                        TextInput::make('status')->disabled(),
                        TextInput::make('razorpay_order_id')->disabled(),
                        TextInput::make('razorpay_payment_id')->disabled(),
                        TextInput::make('amount_paise')->disabled(),
                        TextInput::make('method')->disabled(),
                        Toggle::make('signature_verified')->disabled(),
                    ]),
            ]);
    }
}
