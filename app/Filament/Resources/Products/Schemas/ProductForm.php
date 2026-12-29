<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Artwork details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create'
                                ? $set('slug', Str::slug((string) $state))
                                : null),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(180),
                        TextInput::make('sku')
                            ->label('SKU / Ref')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(40)
                            ->placeholder('KAA-PF-004'),
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Textarea::make('short_description')
                            ->rows(2)
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Pricing & Razorpay readiness')
                    ->description('Choose "Fixed price" for online checkout (Razorpay) or "Starting from" to display a starting rate. Leave on "Ask price on WhatsApp" to hide the price publicly.')
                    ->columns(2)
                    ->schema([
                        Select::make('pricing_type')
                            ->label('Pricing mode')
                            ->options([
                                'request' => 'Ask price on WhatsApp',
                                'starting' => 'Starting from (₹)',
                                'fixed' => 'Fixed price (Razorpay ready)',
                            ])
                            ->default('request')
                            ->live()
                            ->required(),
                        TextInput::make('price_label')
                            ->label('WhatsApp label (when price hidden)')
                            ->default('Ask price on WhatsApp'),
                        TextInput::make('price_inr')
                            ->label('Selling price (INR)')
                            ->numeric()
                            ->prefix('₹')
                            ->minValue(1)
                            ->live(onBlur: true)
                            ->helperText('Used for fixed-price display & Razorpay checkout.')
                            ->required(fn (Get $get): bool => $get('pricing_type') === 'fixed'),
                        TextInput::make('starting_price_inr')
                            ->label('Starting price (INR)')
                            ->numeric()
                            ->prefix('₹')
                            ->minValue(1)
                            ->live(onBlur: true)
                            ->helperText('Used when pricing mode is "Starting from".')
                            ->required(fn (Get $get): bool => $get('pricing_type') === 'starting'),
                        TextInput::make('compare_at_price_inr')
                            ->label('MRP / Cut price (INR)')
                            ->numeric()
                            ->prefix('₹')
                            ->minValue(1)
                            ->live(onBlur: true)
                            ->helperText(function (Get $get): string {
                                $mrp = (int) $get('compare_at_price_inr');
                                $selling = (int) ($get('pricing_type') === 'starting'
                                    ? $get('starting_price_inr')
                                    : $get('price_inr'));

                                if ($mrp > 0 && $selling > 0 && $mrp > $selling) {
                                    $pct = (int) round((($mrp - $selling) / $mrp) * 100);

                                    return "Shows {$pct}% OFF automatically.";
                                }

                                return 'Optional. Must be higher than selling price to show crossed-out MRP & % OFF.';
                            })
                            ->rules([
                                fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get): void {
                                    if ($value === null || $value === '') {
                                        return;
                                    }
                                    $selling = (int) ($get('pricing_type') === 'starting'
                                        ? $get('starting_price_inr')
                                        : $get('price_inr'));
                                    if ($selling > 0 && (int) $value <= $selling) {
                                        $fail('MRP / cut price must be greater than the selling price.');
                                    }
                                },
                            ]),
                    ]),

                Section::make('Specs & visibility')
                    ->columns(3)
                    ->schema([
                        TextInput::make('dimensions')
                            ->placeholder('e.g. 12 × 16 inches'),
                        TextInput::make('materials')
                            ->placeholder('e.g. Acrylic on MDF, wood frame'),
                        Select::make('motif')
                            ->options([
                                'frame-chauk' => 'Frame Chauk',
                                'traditional-chauk' => 'Traditional Chauk',
                                'devotional-lotus' => 'Devotional Lotus',
                                'wall-clock' => 'Wall Clock',
                                'home-decor' => 'Home Decor',
                                'custom-gift' => 'Custom Gift',
                            ])
                            ->default('traditional-chauk'),
                        Toggle::make('customisable')
                            ->default(true),
                        Toggle::make('featured')
                            ->default(false),
                        Toggle::make('best_seller')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('customisation_details')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Product photos')
                    ->description('Upload one or more photos and drag to reorder. The first photo appears as the cover.')
                    ->schema([
                        Repeater::make('images')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->defaultItems(0)
                            ->addActionLabel('Add photo')
                            ->columns(2)
                            ->schema([
                                FileUpload::make('path')
                                    ->label('Photo')
                                    ->disk('public')
                                    ->directory('artwork')
                                    ->image()
                                    ->imageEditor()
                                    ->maxSize(5120)
                                    ->required(),
                                TextInput::make('alt')
                                    ->label('Alt text')
                                    ->maxLength(255)
                                    ->columnSpan(1),
                                Toggle::make('is_primary')
                                    ->label('Primary photo')
                                    ->default(false),
                            ]),
                    ]),
            ]);
    }
}
