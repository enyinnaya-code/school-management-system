<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The live site already has this table (created before migrations were tracked there): nothing to do.
        if (Schema::hasTable('student_transfers')) {
            return;
        }

        Schema::create('student_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->index();
            // The class the student was in when they left. users.class_id is
            // left untouched so old results/report cards still resolve to it.
            $table->unsignedBigInteger('class_id')->nullable();
            $table->string('class_name')->nullable();
            $table->unsignedBigInteger('session_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
            $table->date('transfer_date');
            $table->string('destination_school')->nullable();
            $table->text('reason')->nullable();
            $table->enum('status', ['transferred', 'reverted'])->default('transferred');
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->unsignedBigInteger('reverted_by')->nullable();
            $table->timestamp('reverted_at')->nullable();
            $table->string('revert_reason')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transfers');
    }
};
