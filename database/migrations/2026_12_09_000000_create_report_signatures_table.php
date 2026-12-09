<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_signatures')) {
            return;
        }

        Schema::create('report_signatures', function (Blueprint $table) {
            $table->id();
            $table->string('level')->unique(); // nursery | primary | secondary
            $table->string('file_path')->nullable(); // path on the "public" disk
            $table->string('title')->nullable(); // override for the default title, e.g. "Head Master/Mistress"
            $table->string('name')->nullable(); // the signatory's printed name
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_signatures');
    }
};
