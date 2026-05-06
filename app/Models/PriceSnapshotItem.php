<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceSnapshotItem extends Model
{
    protected $connection = 'production';

    protected $fillable = [
        'snapshot_id',
        'product_id',
        'price',
        'special',
    ];
}

