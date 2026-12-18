<?php

use PrismCms\Enums\ButtonStyle;
use PrismCms\Enums\SocialPlatform;
use PrismCms\Enums\UserRole;

return [
    ButtonStyle::class => [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
    ],
    SocialPlatform::class => [
        'bluesky' => 'Bluesky',
        'facebook' => 'Facebook',
        'github' => 'GitHub',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'threads' => 'Threads',
        'tiktok' => 'TikTok',
        'x' => 'X',
        'youtube' => 'YouTube',
    ],
    UserRole::class => [
        'admin' => 'Admin',
        'editor' => 'Editor',
    ],
];
