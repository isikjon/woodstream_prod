<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceSnapshot extends Model
{
    protected $connection = 'production';

    protected $fillable = [
        'percent',
        'filters',
        'include_online',
        'affected_count',
        'status',
        'created_by',
    ];

    protected $casts = [
        'filters' => 'array',
        'include_online' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PriceSnapshotItem::class, 'snapshot_id');
    }
}

