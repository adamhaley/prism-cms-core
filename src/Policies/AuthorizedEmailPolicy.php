<?php

declare(strict_types=1);

namespace PrismCms\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use PrismCms\Models\AuthorizedEmail;

/**
 * Only admins manage the allow-list, and not their own entry: an admin can't lock themselves
 * out, so the site always keeps at least one admin.
 */
class AuthorizedEmailPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return PagePolicy::isAdmin($user);
    }

    public function create(Authenticatable $user): bool
    {
        return PagePolicy::isAdmin($user);
    }

    public function update(Authenticatable $user, AuthorizedEmail $entry): bool
    {
        return PagePolicy::isAdmin($user) && ! self::isOwn($user, $entry);
    }

    public function delete(Authenticatable $user, AuthorizedEmail $entry): bool
    {
        return $this->update($user, $entry);
    }

    private static function isOwn(Authenticatable $user, AuthorizedEmail $entry): bool
    {
        $email = data_get($user, 'email');

        return is_string($email) && AuthorizedEmail::normalize($email) === $entry->email;
    }
}
