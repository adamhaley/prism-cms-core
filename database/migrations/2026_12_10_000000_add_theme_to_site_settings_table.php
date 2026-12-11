<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The owner's theme choices: a preset by name and single-token overrides. Skips columns a
     * site already has.
     */
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'theme_preset')) {
                $table->string('theme_preset')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'theme_overrides')) {
                $table->json('theme_overrides')->nullable();
            }
        });
    }

    /** Leaves the columns: dropping them would lose the owner's choices. */
    public function down(): void {}
};
