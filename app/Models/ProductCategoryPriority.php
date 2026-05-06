<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCategoryPriority extends Model
{
    protected $connection = 'production';
    protected $table = 'product_category_priorities';
    
    protected $fillable = [
        'id_product',
        'id_category',
        'availability',
        'priority',
    ];

    public $timestamps = true;

    public function product()
    {
        return $this->belongsTo(OldProduct::class, 'id_product');
    }

    public function category()
    {
        return $this->belongsTo(OldCategory::class, 'id_category');
    }
}

