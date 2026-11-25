<?php

declare(strict_types=1);

namespace PrismCms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PrismCms\Enums\SocialPlatform;

/**
 * @property SocialPlatform $platform
 * @property string $url
 * @property int $sort_order
 */
class SocialLink extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
        ];
    }

    /** @return BelongsTo<SiteSetting, $this> */
    public function siteSetting(): BelongsTo
    {
        return $this->belongsTo(config('prism.models.site_setting'));
    }
}
