<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The allow-list of who may sign in to the admin, and as what. A site that already keeps an
     * `authorized_emails` table keeps its entries; one without roles gets the column, and its
     * existing entries become admins, as they could do everything before.
     */
    public function up(): void
    {
        if (! Schema::hasTable('authorized_emails')) {
            Schema::create('authorized_emails', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('role')->default('editor');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            return;
        }

        if (! Schema::hasColumn('authorized_emails', 'role')) {
            Schema::table('authorized_emails', function (Blueprint $table) {
                $table->string('role')->default('editor');
            });
            DB::table('authorized_emails')->update(['role' => 'admin']);
        }
    }

    /** Leaves the table: dropping it would lock everyone out of the admin. */
    public function down(): void {}
};
