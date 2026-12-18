<?php

declare(strict_types=1);

namespace PrismCms\Tests\database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Tests\TestCase;

#[CoversNothing]
class CreateAuthorizedEmailsTableMigrationTest extends TestCase
{
    #[Test]
    public function it_makes_the_entries_of_an_existing_allow_list_without_roles_admins(): void
    {
        Schema::drop('authorized_emails');
        Schema::create('authorized_emails', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->boolean('is_active')->default(true);
        });
        DB::table('authorized_emails')->insert(['email' => 'owner@example.com']);
        $migration = require __DIR__.'/../../database/migrations/2026_12_18_000000_create_authorized_emails_table.php';

        $migration->up();

        $this->assertSame('admin', DB::table('authorized_emails')->value('role'));
    }
}
