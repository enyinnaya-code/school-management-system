<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteApplication extends Model
{
    public const STATUSES = ['new', 'contacted', 'admitted', 'declined'];

    protected $fillable = [
        'child_name', 'date_of_birth', 'gender', 'class_applying', 'previous_school',
        'parent_name', 'phone', 'email', 'address', 'message', 'status',
    ];

    protected $casts = ['date_of_birth' => 'date'];
}
