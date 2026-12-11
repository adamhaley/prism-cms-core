<?php

declare(strict_types=1);

namespace PrismCms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PrismCms\Theme\Theme;

/**
 * The site's settings: one row, created on first use. Sites extend this model for their own
 * settings (a footer tagline, say) and name the subclass in the `prism.models.site_setting`
 * config.
 *
 * @property ?string $contact_email
 * @property ?string $phone
 * @property ?string $address
 * @property ?string $accent_color
 * @property ?string $theme_preset
 * @property ?array<string, array{value: string, base: ?string}> $theme_overrides
 */
class SiteSetting extends Model
{
    protected $table = 'site_settings';

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['theme_overrides' => 'array'];
    }

    public static function current(): static
    {
        /** @var class-string<static> $model */
        $model = config('prism.models.site_setting');

        return $model::query()->firstOrCreate();
    }

    /** @return HasMany<SocialLink, $this> */
    public function socialLinks(): HasMany
    {
        return $this->hasMany(SocialLink::class, 'site_setting_id')->orderBy('sort_order');
    }

    /**
     * The accent colour to use (the admin panel's colour too): the one chosen in the admin, else
     * the theme's design value, else the configured default.
     */
    public function accentColor(): string
    {
        $theme = Theme::current();
        $accent = $theme?->effective($this->themeChosen($theme))['--accent'] ?? $this->accent_color;

        return is_string($accent) && preg_match('/^#[0-9a-f]{6}$/i', $accent) ? $accent : config('prism.accent_color');
    }

    /**
     * The theme overrides, with an accent chosen before the theme panel (`accent_color`) counted
     * as an `--accent` override until the panel is saved.
     *
     * @return array<string, array{value: string, base: ?string}>
     */
    public function themeOverrides(): array
    {
        $overrides = $this->theme_overrides ?? [];

        if ($this->accent_color && ! isset($overrides['--accent'])) {
            $overrides['--accent'] = ['value' => $this->accent_color, 'base' => null];
        }

        return $overrides;
    }

    /** @return array<string, string> the tokens chosen in the admin (preset and overrides) */
    public function themeChosen(?Theme $theme = null): array
    {
        $theme ??= Theme::current();

        if ($theme === null) {
            return $this->accent_color ? ['--accent' => $this->accent_color] : [];
        }

        return $theme->chosen($this->theme_preset, $this->themeOverrides());
    }

    /**
     * The `:root` block to print after the stylesheet, or an empty string when nothing was
     * chosen, so the stylesheet's own values stand.
     */
    public function themeCss(): string
    {
        $theme = Theme::current() ?? new Theme(['--accent' => ['label' => 'Accent', 'type' => 'color']]);

        return $theme->css($this->themeChosen());
    }

    /** @return list<string> stylesheet links for chosen fonts */
    public function themeFontLinks(): array
    {
        return Theme::current()?->fontLinks($this->themeChosen()) ?? [];
    }

    /**
     * Overridden tokens whose design value has changed since the owner set them, with the
     * design's value now.
     *
     * @return array<string, ?string>
     */
    public function themeChangedDefaults(): array
    {
        $theme = Theme::current();
        $changed = [];

        foreach ($this->theme_overrides ?? [] as $token => $override) {
            $base = $theme?->base($token, $this->theme_preset);

            if ($theme !== null && ($override['base'] ?? null) !== null && $override['base'] !== $base) {
                $changed[$token] = $base;
            }
        }

        return $changed;
    }
}
