<?php

declare(strict_types=1);

namespace PrismCms\Tests\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Console\AllowEmailCommand;
use PrismCms\Enums\UserRole;
use PrismCms\Models\AuthorizedEmail;
use PrismCms\Tests\TestCase;

#[CoversClass(AllowEmailCommand::class)]
class AllowEmailCommandTest extends TestCase
{
    #[Test]
    public function it_adds_a_first_admin(): void
    {
        $this->artisan('prism:allow', ['email' => ' Owner@Example.com ', '--admin' => true])
            ->expectsOutputToContain('Added owner@example.com')
            ->assertSuccessful();

        $entry = AuthorizedEmail::query()->sole();
        $this->assertSame('owner@example.com', $entry->email);
        $this->assertSame(UserRole::Admin, $entry->role);
        $this->assertTrue($entry->is_active);
    }

    #[Test]
    public function a_new_entry_without_admin_is_an_editor(): void
    {
        $this->artisan('prism:allow', ['email' => 'editor@example.com'])->assertSuccessful();

        $this->assertSame(UserRole::Editor, AuthorizedEmail::query()->sole()->role);
    }

    #[Test]
    public function it_turns_an_entry_off_and_keeps_its_role(): void
    {
        AuthorizedEmail::factory()->create(['email' => 'owner@example.com', 'role' => UserRole::Admin, 'is_active' => true]);

        $this->artisan('prism:allow', ['email' => 'owner@example.com', '--off' => true])
            ->expectsOutputToContain('Updated owner@example.com')
            ->assertSuccessful();

        $entry = AuthorizedEmail::query()->sole();
        $this->assertFalse($entry->is_active);
        $this->assertSame(UserRole::Admin, $entry->role);
    }

    #[Test]
    public function it_turns_an_entry_back_on_without_changing_its_role(): void
    {
        AuthorizedEmail::factory()->create(['email' => 'owner@example.com', 'role' => UserRole::Admin, 'is_active' => false]);

        $this->artisan('prism:allow', ['email' => 'owner@example.com'])->assertSuccessful();

        $entry = AuthorizedEmail::query()->sole();
        $this->assertTrue($entry->is_active);
        $this->assertSame(UserRole::Admin, $entry->role);
    }

    #[Test]
    public function admin_promotes_an_existing_editor(): void
    {
        AuthorizedEmail::factory()->create(['email' => 'editor@example.com', 'role' => UserRole::Editor]);

        $this->artisan('prism:allow', ['email' => 'editor@example.com', '--admin' => true])->assertSuccessful();

        $this->assertSame(UserRole::Admin, AuthorizedEmail::query()->sole()->role);
    }

    #[Test]
    public function it_refuses_something_that_is_not_an_email(): void
    {
        $this->artisan('prism:allow', ['email' => 'not-an-email'])
            ->expectsOutputToContain('Not an email address')
            ->assertFailed();

        $this->assertSame(0, AuthorizedEmail::query()->count());
    }
}
