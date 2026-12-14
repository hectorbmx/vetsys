<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedVisitTask extends Model
{
    protected $fillable = ['title', 'animal_id'];

    protected $casts = ['completed_at' => 'datetime'];

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }
}
