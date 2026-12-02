<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductReview extends Model
{
    use SoftDeletes;

    protected $table = 'reviews'; // kalau nama tabelmu berbeda, ganti di sini

    protected $fillable = [
        'user_id',
        'product_id',
        'order_id',
        'rating',
        'komentar',
        'edited_count',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
