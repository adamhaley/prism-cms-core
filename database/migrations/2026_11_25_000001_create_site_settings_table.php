<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skips an existing table, so a site that already has its own `site_settings` table keeps it
     * as is.
     */
    public function up(): void
    {
        if (Schema::hasTable('site_settings')) {
            return;
        }

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('contact_email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('accent_color')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Deliberately leaves the table alone: up() may have skipped a site's existing table, and
     * rolling back must never drop its content.
     */
    public function down(): void {}
};
