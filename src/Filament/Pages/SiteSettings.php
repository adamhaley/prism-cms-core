<?php

declare(strict_types=1);

namespace PrismCms\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Models\SiteSetting;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class SiteSettings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $title = 'Site settings';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SiteSetting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model(SiteSetting::current())
            ->statePath('data')
            ->components([
                Section::make('Contact details')
                    ->description('Shown in the contact section and footer across the site.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')->label('Email')->email(),
                        TextInput::make('phone')->tel(),
                        TextInput::make('address')->columnSpanFull(),
                    ]),
                Section::make('Social profiles')
                    ->description('Shown as icons in the footer, in this order.')
                    ->schema([
                        Repeater::make('socialLinks')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->schema([
                                Select::make('platform')->options(SocialPlatform::class)->required(),
                                TextInput::make('url')->label('Link')->url()->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addActionLabel('Add a profile'),
                    ]),
                Section::make('Branding')
                    ->description('The accent colour used across the site: eyebrows, buttons, links and icons. Leave empty for the default.')
                    ->schema([
                        ColorPicker::make('accent_color')
                            ->label('Accent colour')
                            ->hex()
                            ->placeholder(fn (): string => config('prism.accent_color'))
                            // Sites print it into an inline <style> block, where HTML escaping
                            // doesn't protect, so only a plain hex colour is accepted.
                            ->rule('regex:/^#[0-9a-f]{6}$/i'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $settings = SiteSetting::current();
        $settings->update($this->form->getState());
        $this->form->model($settings)->saveRelationships();

        Notification::make()->success()->title('Settings saved')->send();
    }
}
