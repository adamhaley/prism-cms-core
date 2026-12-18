<?php

declare(strict_types=1);

namespace PrismCms\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use PrismCms\Enums\Concerns\TranslatesLabels;

/**
 * An allow-listed user's role in the admin. Editors edit content; admins also manage who may
 * sign in, site settings and the site's structure (system templates).
 */
enum UserRole: string implements HasColor, HasLabel
{
    use TranslatesLabels;

    case Admin = 'admin';
    case Editor = 'editor';

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Editor => 'primary',
        };
    }
}
