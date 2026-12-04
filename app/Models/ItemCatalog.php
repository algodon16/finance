<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class ItemCatalog extends Model
{
    protected $fillable = [
        'external_item_id', 'item_code', 'item_name', 'category',
        'unit_of_measurement', 'reference_unit_price', 'available_stock',
        'source_system', 'last_synchronized_at', 'status',
    ];

    protected $casts = [
        'reference_unit_price' => 'decimal:2',
        'available_stock' => 'integer',
        'last_synchronized_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch($query, $search)
    {
        if (blank($search)) {
            return $query;
        }
        $like = "%{$search}%";
        return $query->where(function ($q) use ($like) {
            $q->where('item_code', 'ilike', $like)
              ->orWhere('item_name', 'ilike', $like)
              ->orWhere('category', 'ilike', $like);
        });
    }

    protected function priceDisplay(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->reference_unit_price !== null
                ? number_format((float) $this->reference_unit_price, 2)
                : 'Price Not Available',
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasValidPrice(): bool
    {
        return $this->isActive() && $this->reference_unit_price !== null && (float) $this->reference_unit_price > 0;
    }

    public static function booted(): void
    {
        static::creating(function ($catalog) {
            if (blank($catalog->item_code)) {
                $catalog->item_code = Str::upper(preg_replace('/\s+/', '-', (string) $catalog->item_name));
            }
        });
    }
}
