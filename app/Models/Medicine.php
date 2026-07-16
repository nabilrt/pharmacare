<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    protected $fillable = [
        'brand_id', 'brand_name', 'slug', 'barcode', 'type', 'dosage_form',
        'generic_id', 'manufacturer_id', 'strength', 'package_container',
        'package_size', 'unit_price', 'is_active',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function generic()
    {
        return $this->belongsTo(Generic::class);
    }

    public function manufacturer()
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    /** Total quantity across all batches. */
    public function totalStock(): int
    {
        return (int) $this->batches()->sum('quantity');
    }

    /** Default selling price: latest batch sale price, else derived from unit price. */
    public function defaultSalePrice(): float
    {
        $batch = $this->batches()->where('quantity', '>', 0)->latest('id')->first();

        return (float) ($batch->sale_price ?? $this->unit_price);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('brand_name', 'like', "%{$term}%")
                ->orWhere('strength', 'like', "%{$term}%")
                ->orWhereHas('generic', fn ($g) => $g->where('name', 'like', "%{$term}%"))
                ->orWhereHas('manufacturer', fn ($m) => $m->where('name', 'like', "%{$term}%"));
        });
    }

    public function typeLabel(): string
    {
        return $this->type === 'herbal' ? __('medicines.herbal') : __('medicines.allopathic');
    }
}
