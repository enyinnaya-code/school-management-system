<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];
}
