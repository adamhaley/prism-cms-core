<?php

declare(strict_types=1);

namespace PrismCms\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use PrismCms\Auth\SignInMethods;

/**
 * Prism's sign-in page (PrismCmsPlugin installs it): "Continue with Google" where a Google
 * client is configured, and the email and password form only where SignInMethods allows it.
 * Elsewhere the form is gone and a crafted Livewire call to authenticate() is refused.
 */
class Login extends BaseLogin
{
    /** The session key for why Google sign-in was refused, shown when the page loads. */
    public const string ErrorKey = 'prism.sign_in_error';

    public function mount(): void
    {
        parent::mount();

        if (is_string($error = session(self::ErrorKey))) {
            Notification::make()->danger()->title($error)->send();
        }
    }

    public function form(Schema $schema): Schema
    {
        return SignInMethods::allowsPassword() ? parent::form($schema) : $schema->components([]);
    }

    public function authenticate(): ?LoginResponse
    {
        abort_unless(SignInMethods::allowsPassword(), 403);

        return parent::authenticate();
    }

    /** @return array<Action> */
    protected function getFormActions(): array
    {
        return [
            ...(SignInMethods::offersGoogle() ? [
                Action::make('google')
                    ->label(__('prism::auth.continue_with_google'))
                    ->url(route('prism.auth.google'))
                    ->color('gray'),
            ] : []),
            ...(SignInMethods::allowsPassword() ? parent::getFormActions() : []),
        ];
    }
}
