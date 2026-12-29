<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.site-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $brand = SiteSetting::getValue('brand', []);
        $this->form->fill($brand);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Brand & announcement')
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')->required(),
                            TextInput::make('wordmark')->required(),
                            TextInput::make('tagline')->columnSpanFull(),
                            TextInput::make('region')->label('Studio address')->columnSpanFull(),
                            TextInput::make('announcement')->label('Top bar text')->columnSpanFull(),
                            TagsInput::make('marquee_items')
                                ->label('Marquee highlights (press Enter after each)')
                                ->columnSpanFull(),
                        ]),
                    Section::make('Contact & social links')
                        ->columns(2)
                        ->schema([
                            TextInput::make('whatsapp_number')
                                ->label('WhatsApp number (digits only, with 91)')
                                ->required(),
                            TextInput::make('whatsapp_display')
                                ->label('WhatsApp display text')
                                ->required(),
                            TextInput::make('email')->email()->required(),
                            TextInput::make('site_url')->url()->required(),
                            TextInput::make('instagram_handle'),
                            TextInput::make('instagram_url')->url(),
                            TextInput::make('facebook_name'),
                            TextInput::make('facebook_url')->url(),
                        ]),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save settings')
                                ->submit('save'),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        SiteSetting::setValue('brand', $state);

        Notification::make()
            ->success()
            ->title('Site settings saved')
            ->send();
    }
}
