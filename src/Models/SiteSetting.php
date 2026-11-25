<?php

declare(strict_types=1);

namespace PrismCms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The site's settings: one row, created on first use. Sites extend this model for their own
 * settings (a footer tagline, say) and name the subclass in the `prism.models.site_setting`
 * config.
 *
 * @property ?string $contact_email
 * @property ?string $phone
 * @property ?string $address
 * @property ?string $accent_color
 */
class SiteSetting extends Model
{
    protected $table = 'site_settings';

    protected $guarded = [];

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

    /** The accent colour to use: the one chosen in the admin, else the site's default. */
    public function accentColor(): string
    {
        return $this->accent_color ?: config('prism.accent_color');
    }
}
