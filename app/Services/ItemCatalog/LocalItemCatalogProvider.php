<?php

namespace App\Services\ItemCatalog;

use App\Models\ItemCatalog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

class LocalItemCatalogProvider implements ItemCatalogProvider
{
    public function search(string $search = null, int $perPage = 25): LengthAwarePaginator
    {
        $query = ItemCatalog::active()->orderBy('item_code');

        if (filled($search)) {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('item_code', 'ilike', $like)
                  ->orWhere('item_name', 'ilike', $like)
                  ->orWhere('category', 'ilike', $like);
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(int $id): ?ItemCatalog
    {
        return ItemCatalog::active()->find($id);
    }

    public function findByCode(string $itemCode): ?ItemCatalog
    {
        return ItemCatalog::active()->where('item_code', $itemCode)->first();
    }

    public function isValid(ItemCatalog $item): bool
    {
        return $item->isActive()
            && $item->reference_unit_price !== null
            && (float) $item->reference_unit_price > 0;
    }

    public function sourceSystem(): string
    {
        return 'LOCAL';
    }

    /** Resolve a search result into the array shape expected by the frontend. */
    public function toItemArray(ItemCatalog $item): array
    {
        return [
            'id' => $item->id,
            'external_item_id' => $item->external_item_id,
            'item_code' => $item->item_code,
            'item_name' => $item->item_name,
            'category' => $item->category,
            'unit_of_measurement' => $item->unit_of_measurement,
            'reference_unit_price' => $item->reference_unit_price,
            'price_display' => $item->price_display,
            'available_stock' => $item->available_stock,
            'source_system' => $item->source_system,
            'status' => $item->status,
            'has_valid_price' => $this->isValid($item),
        ];
    }
}
