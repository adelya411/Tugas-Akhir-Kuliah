<?php

// app/Models/Product.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'user_id',
        'nama',
        'deskripsi',
        'kategori',
        'harga',
        'stok',
        'foto_produk',
        'avg_rating',
        'total_review',
    ];

        public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id'); // owner/petani
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function eligibility()
    {
        return $this->hasOne(ProductEligibility::class, 'product_id', 'id');
    }
}
