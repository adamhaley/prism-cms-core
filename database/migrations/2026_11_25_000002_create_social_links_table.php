<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Skips an existing table, as the other core migrations do. */
    public function up(): void
    {
        if (Schema::hasTable('social_links')) {
            return;
        }

        Schema::create('social_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_setting_id')->constrained()->cascadeOnDelete();
            $table->string('platform');
            $table->string('url');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /** Leaves the table alone, as the other core migrations do. */
    public function down(): void {}
};
