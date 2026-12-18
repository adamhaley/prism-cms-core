<?php

declare(strict_types=1);

namespace PrismCms\Tests\Policies;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Models\AuthorizedEmail;
use PrismCms\Policies\AuthorizedEmailPolicy;
use PrismCms\Tests\Fixtures\User;
use PrismCms\Tests\TestCase;

#[CoversClass(AuthorizedEmailPolicy::class)]
class AuthorizedEmailPolicyTest extends TestCase
{
    #[Test]
    public function it_lets_admins_change_other_entries(): void
    {
        $this->assertTrue((new AuthorizedEmailPolicy)->update(new User(['email' => 'admin@example.com']), new AuthorizedEmail(['email' => 'pat@example.com'])));
    }

    #[Test]
    public function it_keeps_editors_out_of_the_allow_list(): void
    {
        $editor = new User;
        $editor->admin = false;

        $this->assertFalse((new AuthorizedEmailPolicy)->viewAny($editor));
    }

    #[Test]
    public function it_stops_admins_changing_their_own_entry(): void
    {
        $this->assertFalse((new AuthorizedEmailPolicy)->delete(new User(['email' => 'Admin@Example.com']), new AuthorizedEmail(['email' => 'admin@example.com'])));
    }
}
