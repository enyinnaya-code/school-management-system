<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BroadcastRecipient extends Model
{
    protected $fillable = ['broadcast_id', 'name', 'email', 'phone', 'kind', 'processed', 'email_status', 'email_error', 'sms_status', 'sms_error'];

    protected $casts = ['processed' => 'boolean'];

    public function broadcast()
    {
        return $this->belongsTo(Broadcast::class);
    }
}
