<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCommentBand extends Model
{
    protected $fillable = ['min_average', 'teacher_remark', 'head_remark', 'principal_remark'];
}
