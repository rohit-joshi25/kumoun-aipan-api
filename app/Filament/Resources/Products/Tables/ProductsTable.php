<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('primary_image')
                    ->label('Photo')
                    ->state(fn (Product $record): ?string => $record->images()->orderByDesc('is_primary')->orderBy('sort_order')->value('path'))
                    ->disk('public')
                    ->square(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Product $record): string => $record->sku),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable(),
                TextColumn::make('price_display')
                    ->label('Price')
                    ->html()
                    ->state(function (Product $record): string {
                        $discount = $record->discountPercent();
                        $mrpHtml = $discount && $record->compare_at_price_inr
                            ? ' <span style="text-decoration:line-through;color:#888;font-size:0.8em;">₹'.number_format($record->compare_at_price_inr).'</span>'
                              .' <span style="color:#15803d;font-size:0.75em;font-weight:600;">'.$discount.'% OFF</span>'
                            : '';

                        return match ($record->pricing_type) {
                            'fixed' => $record->price_inr ? '₹'.number_format($record->price_inr).$mrpHtml : '—',
                            'starting' => $record->starting_price_inr ? '₹'.number_format($record->starting_price_inr).$mrpHtml : '—',
                            default => e($record->price_label ?: 'Ask on WhatsApp'),
                        };
                    }),
                ToggleColumn::make('featured'),
                ToggleColumn::make('is_active')
                    ->label('Published'),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                SelectFilter::make('pricing_type')
                    ->options([
                        'fixed' => 'Fixed (₹)',
                        'starting' => 'Starting from',
                        'request' => 'Ask on WhatsApp',
                    ]),
                TernaryFilter::make('featured'),
                TernaryFilter::make('is_active')
                    ->label('Published'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
