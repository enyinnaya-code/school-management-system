<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The public website now reads news from announcements and events from the
     * school calendar, so those two get a "show on website" flag and the
     * separate website news/events tables are dropped.
     */
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('content');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('is_all_day');
        });

        Schema::dropIfExists('site_posts');
        Schema::dropIfExists('site_events');
    }

    public function down(): void
    {
        Schema::table('announcements', fn (Blueprint $t) => $t->dropColumn('is_public'));
        Schema::table('events', fn (Blueprint $t) => $t->dropColumn('is_public'));
    }
};
