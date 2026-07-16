<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Generic extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    public function medicines()
    {
        return $this->hasMany(Medicine::class);
    }
}
