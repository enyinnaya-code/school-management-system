<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportSignature extends Model
{
    protected $fillable = ['level', 'file_path', 'title', 'name'];
}
