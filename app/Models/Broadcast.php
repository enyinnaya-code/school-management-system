<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Broadcast extends Model
{
    protected $fillable = ['created_by', 'subject', 'body', 'audience', 'class_ids', 'channels', 'status', 'total', 'completed_at'];

    protected $casts = ['class_ids' => 'array', 'channels' => 'array', 'completed_at' => 'datetime'];

    public const AUDIENCES = [
        'all_parents' => 'All parents',
        'class_parents' => 'Parents of selected classes',
        'all_staff' => 'All staff (teachers and office)',
        'everyone' => 'Parents and staff',
    ];

    public function recipients()
    {
        return $this->hasMany(BroadcastRecipient::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function wants(string $channel): bool
    {
        return in_array($channel, $this->channels ?? [], true);
    }
}
