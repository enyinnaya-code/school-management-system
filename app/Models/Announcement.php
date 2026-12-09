<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Announcement extends Model
{
    //

    use HasFactory;

    protected $fillable = ['content', 'user_id', 'is_public'];

    protected $casts = ['is_public' => 'boolean'];

    /** Announcements ticked "show on public website" appear as school news. */
    public function scopePublicNews($q)
    {
        return $q->where('is_public', true)->latest();
    }

    /** First line of the announcement as plain text, used as the news headline. */
    public function getHeadlineAttribute(): string
    {
        $text = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], "
", $this->content))));
        $first = strtok($text, "
") ?: $text;

        return \Illuminate\Support\Str::limit($first, 90);
    }

    public function getPlainAttribute(): string
    {
        return trim(html_entity_decode(strip_tags($this->content)));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

   
    public function users()
    {
        return $this->belongsToMany(User::class, 'announcement_user')
                    ->withPivot('read_at')
                    ->withTimestamps();
    }
}
