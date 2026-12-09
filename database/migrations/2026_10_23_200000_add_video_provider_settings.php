<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin-editable settings for the e-classroom video service. Secrets are stored encrypted.
        Schema::create('eclass_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->timestamps();
        });

        // Each class remembers which service it was scheduled on, so changing the setting later never breaks old classes.
        Schema::table('e_class_sessions', function (Blueprint $table) {
            $table->string('provider', 30)->nullable()->after('room_name');
            $table->text('meeting_url')->nullable()->after('provider');
            $table->text('host_url')->nullable()->after('meeting_url');
            $table->string('external_id')->nullable()->after('host_url');
        });
    }

    public function down(): void
    {
        Schema::table('e_class_sessions', function (Blueprint $table) {
            $table->dropColumn(['provider', 'meeting_url', 'host_url', 'external_id']);
        });
        Schema::dropIfExists('eclass_settings');
    }
};
