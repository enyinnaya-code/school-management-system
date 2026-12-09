<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteGallery extends Model
{
    protected $table = 'site_gallery';

    protected $fillable = ['caption', 'album', 'image'];
}
