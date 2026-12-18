<?php

declare(strict_types=1);

namespace PrismCms\Auth;

/**
 * How people sign in to the admin. Google, against the allow-list, wherever a Google client is
 * configured. Email and password only locally and on agent previews, where Google isn't
 * registered: a break-glass that a deployed site never offers.
 */
class SignInMethods
{
    /** The environments that offer email and password sign-in and seed a break-glass admin. */
    public const array PasswordEnvironments = ['local', 'preview'];

    public static function allowsPassword(): bool
    {
        return app()->environment(self::PasswordEnvironments);
    }

    public static function offersGoogle(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}
