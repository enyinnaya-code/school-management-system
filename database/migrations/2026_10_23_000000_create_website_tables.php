<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('site_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->string('image')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('site_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('site_gallery', function (Blueprint $table) {
            $table->id();
            $table->string('caption')->nullable();
            $table->string('album')->nullable();
            $table->string('image');
            $table->timestamps();
        });

        Schema::create('site_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('site_applications', function (Blueprint $table) {
            $table->id();
            $table->string('child_name');
            $table->date('date_of_birth');
            $table->string('gender', 10);
            $table->string('class_applying');
            $table->string('previous_school')->nullable();
            $table->string('parent_name');
            $table->string('phone');
            $table->string('email');
            $table->text('address')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['site_applications', 'site_messages', 'site_gallery', 'site_events', 'site_posts', 'site_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
