<?php

declare(strict_types=1);

namespace PrismCms\Tests\Auth;

use Filament\Facades\Filament;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Auth\AuthorizedByAllowList;
use PrismCms\Database\Factories\AuthorizedEmailFactory;
use PrismCms\Filament\Resources\Pages\PageResource;
use PrismCms\Models\AuthorizedEmail;
use PrismCms\Tests\Fixtures\AllowListedUser;
use PrismCms\Tests\TestCase;

#[CoversClass(AuthorizedByAllowList::class)]
#[CoversClass(AuthorizedEmail::class)]
class AuthorizedByAllowListTest extends TestCase
{
    public static function entryProvider(): Generator
    {
        yield 'active admin' => [fn (AuthorizedEmailFactory $entry) => $entry->admin(), [true, true]];
        yield 'active editor' => [fn (AuthorizedEmailFactory $entry) => $entry, [true, false]];
        yield 'inactive admin' => [fn (AuthorizedEmailFactory $entry) => $entry->admin()->inactive(), [false, false]];
        yield 'no entry' => [null, [false, false]];
    }

    /** @param (callable(AuthorizedEmailFactory): AuthorizedEmailFactory)|null $entry */
    #[Test]
    #[DataProvider('entryProvider')]
    public function it_admits_and_ranks_users_by_their_allow_list_entry(?callable $entry, array $expected): void
    {
        if ($entry !== null) {
            $entry(AuthorizedEmail::factory())->create(['email' => 'pat@example.com']);
        }
        $user = new AllowListedUser(['email' => 'pat@example.com']);

        $this->assertSame($expected, [$user->canAccessPanel(Filament::getPanel('admin')), $user->isAdmin()]);
    }

    #[Test]
    public function it_matches_the_email_regardless_of_case(): void
    {
        AuthorizedEmail::factory()->create(['email' => ' Pat@Example.com ']);

        $this->assertTrue((new AllowListedUser(['email' => 'PAT@example.COM']))->canAccessPanel(Filament::getPanel('admin')));
    }

    #[Test]
    public function it_refuses_a_signed_in_user_once_their_entry_is_turned_off(): void
    {
        $entry = AuthorizedEmail::factory()->create(['email' => 'pat@example.com']);
        $user = AllowListedUser::query()->create(['name' => 'Pat', 'email' => 'pat@example.com', 'password' => 'x']);
        $this->actingAs($user)->get(PageResource::getUrl())->assertSuccessful();

        $entry->update(['is_active' => false]);

        $this->actingAs($user->fresh())->get(PageResource::getUrl())->assertForbidden();
    }
}
