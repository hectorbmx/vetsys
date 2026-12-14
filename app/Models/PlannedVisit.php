<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlannedVisit extends Model
{
    protected $fillable = ['customer_id', 'visit_date', 'visit_time', 'location'];

    protected $casts = [
        'visit_date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function animals(): BelongsToMany
    {
        return $this->belongsToMany(Animal::class)->withTrashed();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(PlannedVisitTask::class);
    }
}
