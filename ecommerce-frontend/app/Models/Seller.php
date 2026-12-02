<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seller extends Model
{
    protected $fillable = ['name','avatar','active_text'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id')
                    ->where('jenis_pengguna', 'Petani');
    }

}
