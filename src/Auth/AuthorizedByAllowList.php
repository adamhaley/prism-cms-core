<?php

declare(strict_types=1);

namespace PrismCms\Auth;

use Filament\Panel;
use PrismCms\Enums\UserRole;
use PrismCms\Models\AuthorizedEmail;

/**
 * For the site's user model, with `implements FilamentUser, HasAdminRole`: a user may use the
 * admin while their email has an active allow-list entry, in that entry's role. The entry is
 * read once per request, so revoking it or changing its role applies on the next one.
 *
 * @property string $email
 */
trait AuthorizedByAllowList
{
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->prismRole() !== null;
    }

    public function isAdmin(): bool
    {
        return $this->prismRole() === UserRole::Admin;
    }

    /** The role of the user's active allow-list entry; null without one. */
    public function prismRole(): ?UserRole
    {
        return once(fn (): ?UserRole => AuthorizedEmail::activeFor($this->email)?->role);
    }
}
