<?php

declare(strict_types=1);

namespace PrismCms\Auth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use PrismCms\Enums\UserRole;
use PrismCms\Models\AuthorizedEmail;

/**
 * The break-glass admin: one Admin who signs in with a password, from PRISM_ADMIN_EMAIL and
 * PRISM_ADMIN_PASSWORD. Only where SignInMethods allows passwords (local and agent previews);
 * anywhere else it does nothing, even with the variables set. Running it again resets the
 * password to the configured one.
 */
class BreakGlassAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! SignInMethods::allowsPassword()) {
            return;
        }

        $email = config('prism.admin.email');
        $password = config('prism.admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('Set PRISM_ADMIN_EMAIL and PRISM_ADMIN_PASSWORD to seed the break-glass admin.');

            return;
        }

        $email = AuthorizedEmail::normalize($email);
        AuthorizedEmail::query()->updateOrCreate(['email' => $email], ['role' => UserRole::Admin, 'is_active' => true]);

        /** @var class-string<Model> $model */
        $model = config('auth.providers.users.model');
        $model::query()->updateOrCreate(['email' => $email], [
            'name' => config('prism.admin.name') ?: 'Admin',
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
    }
}
