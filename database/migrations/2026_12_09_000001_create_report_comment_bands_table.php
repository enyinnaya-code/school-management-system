<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_comment_bands')) {
            return;
        }

        Schema::create('report_comment_bands', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('min_average')->unique(); // the band's lower bound (80, 70, 60, 46, 45, 0)
            $table->text('teacher_remark');
            $table->text('head_remark'); // head master/mistress (primary)
            $table->text('principal_remark'); // principal (secondary)
            $table->timestamps();
        });

        // Seed with the agreed wording - editable afterwards from School Setup > Report Comments.
        $now = now();
        DB::table('report_comment_bands')->insert([
            ['min_average' => 80, 'teacher_remark' => 'Excellent result. Keep up the good work.', 'head_remark' => 'You have done very well. Keep it up!', 'principal_remark' => 'Outstanding performance. I am proud of your effort.', 'created_at' => $now, 'updated_at' => $now],
            ['min_average' => 70, 'teacher_remark' => 'Very good result. Keep working hard.', 'head_remark' => 'Well done. You can still do better.', 'principal_remark' => 'A very good performance. Keep the momentum.', 'created_at' => $now, 'updated_at' => $now],
            ['min_average' => 60, 'teacher_remark' => 'Good performance. Put in more effort.', 'head_remark' => 'You are doing well, but you can do better.', 'principal_remark' => 'A good result. Be more serious with your studies.', 'created_at' => $now, 'updated_at' => $now],
            ['min_average' => 46, 'teacher_remark' => 'Fair result. You need to work harder.', 'head_remark' => 'You can do better. Take your studies more seriously.', 'principal_remark' => 'Try harder next term for a better result.', 'created_at' => $now, 'updated_at' => $now],
            ['min_average' => 45, 'teacher_remark' => 'Passed. Work harder next term.', 'head_remark' => 'A narrow pass. Put in more effort to achieve better results.', 'principal_remark' => 'You have passed, but there is still much room for improvement.', 'created_at' => $now, 'updated_at' => $now],
            ['min_average' => 0, 'teacher_remark' => 'Poor result. You need to sit up.', 'head_remark' => 'More seriousness and commitment are required.', 'principal_remark' => 'You must improve your attitude towards your studies.', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('report_comment_bands');
    }
};
