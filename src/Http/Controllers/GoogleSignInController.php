<?php

declare(strict_types=1);

namespace PrismCms\Http\Controllers;

use Filament\Facades\Filament;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\User as GoogleUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use PrismCms\Auth\SignInMethods;
use PrismCms\Filament\Pages\Auth\Login;
use PrismCms\Models\AuthorizedEmail;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

/**
 * "Continue with Google": admits a verified Google account whose email is on the allow-list,
 * creating its user on the first sign-in. The callback URL is built from the request's own host,
 * so a site answering on two hosts keeps each round trip on the host it began on (the session
 * holding Socialite's state belongs to that host).
 */
class GoogleSignInController
{
    public function redirect(): SymfonyRedirectResponse
    {
        abort_unless(SignInMethods::offersGoogle(), 404);

        return self::google()->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(SignInMethods::offersGoogle(), 404);

        try {
            $googleUser = self::google()->user();
        } catch (InvalidStateException|ClientException) {
            return $this->refuse('google_failed');
        }

        $entry = self::isVerified($googleUser) ? AuthorizedEmail::activeFor($googleUser->getEmail()) : null;

        if ($entry === null) {
            return $this->refuse('not_allowed');
        }

        Filament::auth()->login($this->userFor($entry, $googleUser), remember: true);
        $request->session()->regenerate();

        return redirect()->intended(Filament::getUrl());
    }

    private static function isVerified(GoogleUser $googleUser): bool
    {
        $raw = $googleUser instanceof AbstractUser ? $googleUser->getRaw() : [];

        return filled($googleUser->getEmail()) && ($raw['email_verified'] ?? false) === true;
    }

    /** The site's user for the entry's email, created on the first sign-in. */
    /**
     * The Google provider with Prism's own callback. Built here rather than through
     * Socialite::driver(), which refuses a `services.google` config without a `redirect` key.
     */
    private static function google(): GoogleProvider
    {
        /** @var GoogleProvider */
        return Socialite::buildProvider(GoogleProvider::class, [
            ...(array) config('services.google'),
            'redirect' => route('prism.auth.google.callback'),
        ]);
    }

    private function userFor(AuthorizedEmail $entry, GoogleUser $googleUser): Model
    {
        /** @var class-string<Model> $model */
        $model = config('auth.providers.users.model');

        return $model::query()->firstOrCreate(['email' => $entry->email], [
            'name' => $googleUser->getName() ?: $entry->email,
            // Required by the users table; never used, as this account signs in with Google.
            'password' => Str::password(32),
        ]);
    }

    private function refuse(string $message): RedirectResponse
    {
        return redirect(Filament::getLoginUrl())->with(Login::ErrorKey, __('prism::auth.'.$message));
    }
}
