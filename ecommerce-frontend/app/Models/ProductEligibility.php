<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductEligibility extends Model
{
    protected $table = 'product_eligibilities';

    protected $fillable = [
        'product_id',
        'cf',
        'kategori',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
