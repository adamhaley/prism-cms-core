<?php

declare(strict_types=1);

namespace PrismCms\Tests\Fixtures;

use Filament\Models\Contracts\FilamentUser;
use Illuminate\Foundation\Auth\User as Authenticatable;
use PrismCms\Auth\AuthorizedByAllowList;
use PrismCms\Contracts\HasAdminRole;

/** A site's user model as Prism expects it: admitted and given a role by the allow-list. */
class AllowListedUser extends Authenticatable implements FilamentUser, HasAdminRole
{
    use AuthorizedByAllowList;

    protected $table = 'users';

    protected $guarded = [];
}
