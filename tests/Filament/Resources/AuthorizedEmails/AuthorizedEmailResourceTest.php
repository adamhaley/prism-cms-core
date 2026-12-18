<?php

declare(strict_types=1);

namespace PrismCms\Tests\Filament\Resources\AuthorizedEmails;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Enums\UserRole;
use PrismCms\Filament\Resources\AuthorizedEmails\AuthorizedEmailResource;
use PrismCms\Filament\Resources\AuthorizedEmails\Pages\ManageAuthorizedEmails;
use PrismCms\Tests\Fixtures\User;
use PrismCms\Tests\TestCase;

#[CoversClass(AuthorizedEmailResource::class)]
class AuthorizedEmailResourceTest extends TestCase
{
    #[Test]
    public function it_adds_an_email_in_lower_case(): void
    {
        $this->actingAs(User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x']));

        Livewire::test(ManageAuthorizedEmails::class)
            ->callAction(TestAction::make('create')->table(), ['email' => 'Pat@Example.com', 'role' => UserRole::Editor->value, 'is_active' => true])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('authorized_emails', ['email' => 'pat@example.com', 'role' => 'editor']);
    }
}
