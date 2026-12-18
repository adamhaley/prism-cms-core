<?php

declare(strict_types=1);

namespace PrismCms\Tests\Auth;

use Generator;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Auth\BreakGlassAdminSeeder;
use PrismCms\Enums\UserRole;
use PrismCms\Models\AuthorizedEmail;
use PrismCms\Tests\TestCase;

#[CoversClass(BreakGlassAdminSeeder::class)]
class BreakGlassAdminSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['prism.admin' => ['name' => null, 'email' => 'Owner@Example.com', 'password' => 'password']]);
    }

    public static function environmentProvider(): Generator
    {
        yield 'local' => ['local', true];
        yield 'agent preview' => ['preview', true];
        yield 'production' => ['production', false];
    }

    #[Test]
    #[DataProvider('environmentProvider')]
    public function it_seeds_the_admin_only_where_passwords_are_accepted(string $environment, bool $expected): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);

        (new BreakGlassAdminSeeder)->run();
        // Testbench rolls its migrations back at teardown, which asks for confirmation in production.
        $this->app->detectEnvironment(fn (): string => 'testing');

        $this->assertSame($expected, Auth::validate(['email' => 'owner@example.com', 'password' => 'password']));
    }

    #[Test]
    public function it_allow_lists_the_admin_as_an_admin(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        (new BreakGlassAdminSeeder)->run();

        $this->assertSame(UserRole::Admin, AuthorizedEmail::activeFor('owner@example.com')?->role);
    }

    #[Test]
    public function it_skips_without_a_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
        config(['prism.admin.password' => null]);

        (new BreakGlassAdminSeeder)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
