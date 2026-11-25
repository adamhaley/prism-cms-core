<?php

declare(strict_types=1);

namespace PrismCms\Enums;

use Filament\Support\Contracts\HasLabel;
use PrismCms\Enums\Concerns\TranslatesLabels;

enum SocialPlatform: string implements HasLabel
{
    use TranslatesLabels;

    case Bluesky = 'bluesky';
    case Facebook = 'facebook';
    case GitHub = 'github';
    case Instagram = 'instagram';
    case LinkedIn = 'linkedin';
    case Threads = 'threads';
    case TikTok = 'tiktok';
    case X = 'x';
    case YouTube = 'youtube';
}
