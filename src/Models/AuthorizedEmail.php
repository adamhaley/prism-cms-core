<?php

declare(strict_types=1);

namespace PrismCms\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PrismCms\Database\Factories\AuthorizedEmailFactory;
use PrismCms\Enums\UserRole;

/**
 * An email allowed to sign in to the admin, with its role. Turning an entry off, deleting it or
 * changing its role applies on the user's next request: access is read from here each time.
 *
 * @property string $email
 * @property UserRole $role
 * @property bool $is_active
 */
class AuthorizedEmail extends Model
{
    /** @use HasFactory<AuthorizedEmailFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AuthorizedEmail $entry): void {
            $entry->email = self::normalize($entry->email);
        });
    }

    protected static function newFactory(): AuthorizedEmailFactory
    {
        return AuthorizedEmailFactory::new();
    }

    /** The active entry for an email, matched without regard to case or surrounding spaces. */
    public static function activeFor(?string $email): ?self
    {
        if (blank($email)) {
            return null;
        }

        return self::query()->active()->where('email', self::normalize($email))->first();
    }

    public static function normalize(string $email): string
    {
        return Str::lower(trim($email));
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
