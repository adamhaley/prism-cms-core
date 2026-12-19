<?php

declare(strict_types=1);

namespace PrismCms\Tests\Http\Controllers;

use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Filament\Pages\Auth\Login;
use PrismCms\Http\Controllers\GoogleSignInController;
use PrismCms\Models\AuthorizedEmail;
use PrismCms\Tests\TestCase;

#[CoversClass(GoogleSignInController::class)]
class GoogleSignInControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => ['client_id' => 'id', 'client_secret' => 'secret']]);
    }

    #[Test]
    public function it_signs_in_an_allow_listed_account_and_creates_its_user(): void
    {
        AuthorizedEmail::factory()->create(['email' => 'pat@example.com']);
        $this->googleReturns('Pat@Example.com', verified: true);

        $this->get(route('prism.auth.google.callback'));

        $this->assertSame('pat@example.com', auth()->user()?->email);
    }

    #[Test]
    public function it_refuses_an_account_that_is_not_on_the_allow_list(): void
    {
        $this->googleReturns('stranger@example.com', verified: true);

        $this->get(route('prism.auth.google.callback'))->assertSessionHas(Login::ErrorKey);

        $this->assertGuest();
    }

    #[Test]
    public function it_refuses_an_unverified_email(): void
    {
        AuthorizedEmail::factory()->create(['email' => 'pat@example.com']);
        $this->googleReturns('pat@example.com', verified: false);

        $this->get(route('prism.auth.google.callback'));

        $this->assertDatabaseMissing('users', ['email' => 'pat@example.com']);
    }

    #[Test]
    public function it_sends_the_browser_to_google_with_its_own_callback_and_no_redirect_in_the_config(): void
    {
        $this->get(route('prism.auth.google'))
            ->assertRedirectContains('redirect_uri='.urlencode(route('prism.auth.google.callback')));
    }

    #[Test]
    public function it_is_not_found_without_a_google_client(): void
    {
        config(['services.google' => []]);

        $this->get(route('prism.auth.google'))->assertNotFound();
    }

    private function googleReturns(string $email, bool $verified): void
    {
        $googleUser = (new GoogleUser)
            ->map(['id' => '1', 'name' => 'Pat', 'email' => $email])
            ->setRaw(['email_verified' => $verified]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('buildProvider')->andReturn($provider);
    }
}
