<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitCalendarConnection extends Model
{
    protected $fillable = ['tenant_id', 'user_id', 'calendar_id', 'refresh_token', 'last_synced_at', 'sync_error'];

    protected $hidden = ['refresh_token'];

    protected $casts = [
        'refresh_token' => 'encrypted',
        'last_synced_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
