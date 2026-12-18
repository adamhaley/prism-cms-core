<?php

declare(strict_types=1);

namespace PrismCms\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Models\SiteSetting;
use PrismCms\Policies\PagePolicy;
use PrismCms\Theme\Theme;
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

    /** Admins only: settings change the whole site, its look included. */
    public static function canAccess(): bool
    {
        return PagePolicy::isAdmin(auth()->user());
    }

    public function mount(): void
    {
        $settings = SiteSetting::current();

        $this->form->fill([...$settings->attributesToArray(), 'theme' => self::savedTheme($settings), 'theme_unlocked' => false]);
    }

    /**
     * The saved overrides as form state.
     *
     * @return array<string, string>
     */
    private static function savedTheme(SiteSetting $settings): array
    {
        $theme = [];

        foreach ($settings->themeOverrides() as $token => $override) {
            $theme[self::themeKey($token)] = $override['value'];
        }

        return $theme;
    }

    /**
     * Relocking without saving puts the saved theme back, so the form never shows changes that
     * won't be kept.
     */
    private function discardThemeChanges(): void
    {
        $settings = SiteSetting::current();
        $saved = self::savedTheme($settings);
        $current = array_filter($this->data['theme'] ?? [], fn (mixed $value): bool => filled($value));

        if ($current == $saved && ($this->data['theme_preset'] ?? null) === $settings->theme_preset) {
            return;
        }

        $this->data['theme'] = $saved;
        $this->data['theme_preset'] = $settings->theme_preset;
        $this->previewTheme();

        Notification::make()->warning()->title('Unsaved theme changes discarded')
            ->body('Locking puts back the saved theme. Use Save theme to keep changes.')->send();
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
                $this->themeSection(),
                Section::make('Branding')
                    ->description('The accent colour used across the site: eyebrows, buttons, links and icons. Leave empty for the default.')
                    // A site with a theme sets its accent in the theme panel instead.
                    ->visible(fn (): bool => Theme::current() === null)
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
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $settings = SiteSetting::current();
        $state = $this->form->getState();
        unset($state['theme']);
        $theme = Theme::current();

        // Locked, the theme fields are disabled and left out of the state, so nothing changes.
        if ($theme !== null && ($this->data['theme_unlocked'] ?? false)) {
            [$preset, $overrides] = $this->themeChoices($theme, $settings);
            $failures = $theme->contrastFailures($theme->effective($theme->chosen($preset, $overrides)));

            if ($failures !== []) {
                Notification::make()->danger()->title('Some text would be hard to read')
                    ->body('Below '.Theme::MinimumContrast.':1 contrast: '.implode(', ', $failures).'. Nothing was saved.')
                    ->persistent()->send();

                return;
            }

            $state = [...$state, 'theme_preset' => $preset, 'theme_overrides' => $overrides ?: null, 'accent_color' => null];
            $this->data['theme_unlocked'] = false;
        }

        $settings->update($state);
        $this->form->model($settings)->saveRelationships();

        Notification::make()->success()->title('Settings saved')->send();
    }

    /** Clears the preset and every override in the form; saving keeps it. */
    public function resetTheme(): void
    {
        $this->data['theme_preset'] = null;
        $this->data['theme'] = [];
        $this->previewTheme();
    }

    /** Livewire hook: a theme change updates the live preview. */
    public function updated(string $name): void
    {
        if (str_starts_with($name, 'data.theme')) {
            $this->previewTheme();
        }
    }

    /** Sends the form's unsaved theme to the preview frame. */
    private function previewTheme(): void
    {
        $theme = Theme::current();

        if ($theme === null) {
            return;
        }

        [$preset, $overrides] = $this->themeChoices($theme, SiteSetting::current());
        $effective = $theme->effective($theme->chosen($preset, $overrides));

        $this->dispatch('prism-theme-preview', css: $theme->css($effective), fonts: $theme->fontLinks($effective));
    }

    /**
     * The preset and overrides in the form. An override keeps the design value it replaced
     * while it's unchanged, so a later change to that value can be flagged.
     *
     * @return array{0: ?string, 1: array<string, array{value: string, base: ?string}>}
     */
    private function themeChoices(Theme $theme, SiteSetting $settings): array
    {
        $preset = $this->data['theme_preset'] ?? null;
        $preset = is_string($preset) && isset($theme->presets[$preset]) ? $preset : null;
        $saved = $settings->theme_overrides ?? [];
        $overrides = [];

        foreach (array_keys($theme->tokens) as $token) {
            $value = $this->data['theme'][self::themeKey($token)] ?? null;

            if ($theme->isValid($token, $value)) {
                $kept = ($saved[$token]['value'] ?? null) === $value ? ($saved[$token]['base'] ?? null) : null;
                $overrides[$token] = ['value' => (string) $value, 'base' => $kept ?? $theme->base($token, $preset)];
            }
        }

        return [$preset, $overrides];
    }

    private function themeSection(): Section
    {
        $theme = Theme::current();

        if ($theme === null) {
            return Section::make('Theme')->hidden();
        }

        $locked = fn (Get $get): bool => ! $get('theme_unlocked');

        return Section::make('Theme')
            ->description('Colours, fonts and sizes from the site\'s design. Empty fields use the design\'s value. Locked so nothing changes by accident: unlock, change, Save theme.')
            ->afterHeader([
                Action::make('saveTheme')->label('Save theme')
                    ->disabled(fn (): bool => ! ($this->data['theme_unlocked'] ?? false))
                    ->action(fn () => $this->save()),
                Action::make('resetTheme')->label('Reset all to design')->color('gray')
                    ->disabled(fn (): bool => ! ($this->data['theme_unlocked'] ?? false))
                    ->action(fn () => $this->resetTheme()),
            ])
            ->columns(2)
            ->schema([
                Toggle::make('theme_unlocked')->label('Unlock to change')->dehydrated(false)->live()->columnSpanFull()
                    ->helperText('Saving locks it again. Locking without saving puts back the saved theme.')
                    ->afterStateUpdated(function (bool $state): void {
                        if (! $state) {
                            $this->discardThemeChanges();
                        }
                    }),
                Select::make('theme_preset')->label('Starting point')
                    ->options(array_combine(array_keys($theme->presets), array_keys($theme->presets)))
                    ->placeholder('The design')
                    ->live()->disabled($locked)->columnSpanFull(),
                ...array_map(fn (string $token): Field => $this->themeField($theme, $token, $locked), array_keys($theme->tokens)),
                View::make('prism::theme-preview')->viewData(['url' => url('/')])->columnSpanFull(),
            ]);
    }

    private function themeField(Theme $theme, string $token, \Closure $locked): Field
    {
        $spec = $theme->tokens[$token];
        $path = 'theme.'.self::themeKey($token);

        $field = match ($spec['type']) {
            'color' => ColorPicker::make($path)->hex()->rule('regex:/^#[0-9a-f]{6}$/i'),
            'font' => Select::make($path)->options(array_combine(array_keys($spec['options'] ?? []), array_keys($spec['options'] ?? []))),
            'length' => TextInput::make($path)->numeric()->minValue($spec['min'] ?? null)->maxValue($spec['max'] ?? null)
                ->step($spec['step'] ?? 'any')->suffix($spec['unit'] ?? null),
        };

        $changed = SiteSetting::current()->themeChangedDefaults();

        return $field
            ->label($spec['label'])
            ->placeholder(fn (Get $get): ?string => $theme->base($token, $get('theme_preset')))
            ->live(onBlur: $spec['type'] === 'length')
            ->disabled($locked)
            ->hint(array_key_exists($token, $changed) ? 'The design has changed since you set this (now '.($changed[$token] ?? 'unset').')' : null)
            ->hintColor('warning')
            ->hintAction(
                Action::make('reset'.str_replace('-', '', self::themeKey($token)))->label('Reset to design')
                    ->visible(fn (Get $get): bool => filled($get($path)))
                    ->action(function (Set $set) use ($path): void {
                        $set($path, null);
                        $this->previewTheme();
                    }),
            );
    }

    /** A token's key in the form state: `--font-display` → `font-display`. */
    private static function themeKey(string $token): string
    {
        return ltrim($token, '-');
    }
}
