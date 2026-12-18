<?php

declare(strict_types=1);

namespace PrismCms\Tests\Filament\Pages\Auth;

use Generator;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Auth\SignInMethods;
use PrismCms\Filament\Pages\Auth\Login;
use PrismCms\Tests\Fixtures\User;
use PrismCms\Tests\TestCase;

#[CoversClass(Login::class)]
#[CoversClass(SignInMethods::class)]
class LoginTest extends TestCase
{
    public static function environmentProvider(): Generator
    {
        yield 'local' => ['local', true];
        yield 'agent preview' => ['preview', true];
        yield 'production' => ['production', false];
        yield 'staging' => ['staging', false];
    }

    #[Test]
    #[DataProvider('environmentProvider')]
    public function it_signs_in_with_a_password_only_locally_and_on_previews(string $environment, bool $expected): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);
        User::query()->create(['name' => 'Pat', 'email' => 'pat@example.com', 'password' => Hash::make('password')]);

        rescue(fn () => Livewire::test(Login::class)
            ->set('data.email', 'pat@example.com')
            ->set('data.password', 'password')
            ->call('authenticate'), report: false);
        // Testbench rolls its migrations back at teardown, which asks for confirmation in production.
        $this->app->detectEnvironment(fn (): string => 'testing');

        $this->assertSame($expected, auth()->check());
    }

    #[Test]
    public function it_offers_google_when_a_client_is_configured(): void
    {
        config(['services.google' => ['client_id' => 'id', 'client_secret' => 'secret']]);

        $this->get(route('filament.admin.auth.login'))->assertSee(route('prism.auth.google'));
    }

    #[Test]
    public function it_hides_google_without_a_client(): void
    {
        $this->get(route('filament.admin.auth.login'))->assertDontSee(route('prism.auth.google'));
    }
}
