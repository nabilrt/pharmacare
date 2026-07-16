<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'company', 'phone', 'email', 'address',
        'opening_balance', 'due_balance', 'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'due_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }
}
