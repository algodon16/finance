<?php

namespace App\Services\ItemCatalog;

use App\Models\ItemCatalog;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Config;

/**
 * Item catalog service.
 *
 * Delegates data access to an ItemCatalogProvider. The default provider
 * reads from the local `item_catalogs` table (SOURCE SYSTEM: LOCAL).
 *
 * Future PCMS integration: bind a provider that implements
 * ItemCatalogProvider and calls the authenticated PCMS REST API. No
 * frontend or controller changes are required because this service is the
 * single access point.
 */
class ItemCatalogService
{
    protected ItemCatalogProvider $provider;

    public function __construct(?ItemCatalogProvider $provider = null)
    {
        $this->provider = $provider ?? $this->resolveProvider();
    }

    protected function resolveProvider(): ItemCatalogProvider
    {
        $name = Config::get('item_catalog.provider', 'local');

        return match ($name) {
            'local' => new LocalItemCatalogProvider(),
            default => throw new \InvalidArgumentException("Unknown item catalog provider: {$name}"),
        };
    }

    public function search(string $search = null, int $perPage = 25): LengthAwarePaginator
    {
        return $this->provider->search($search, $perPage);
    }

    public function find(int $id): ?ItemCatalog
    {
        return $this->provider->find($id);
    }

    public function findByCode(string $itemCode): ?ItemCatalog
    {
        return $this->provider->findByCode($itemCode);
    }

    public function isValid(ItemCatalog $item): bool
    {
        return $this->provider->isValid($item);
    }

    public function sourceSystem(): string
    {
        return $this->provider->sourceSystem();
    }

    public function toItemArray(ItemCatalog $item): array
    {
        if (method_exists($this->provider, 'toItemArray')) {
            return $this->provider->toItemArray($item);
        }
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

    /** Compute subtotal with decimal-safe math. */
    public static function computeSubtotal(int $quantity, float $unitPrice): string
    {
        return bcmul((string) $quantity, (string) $unitPrice, 2);
    }

    /** Compute grand total from item arrays. */
    public static function computeTotal(array $lines): float
    {
        $total = 0.0;
        foreach ($lines as $line) {
            $total += (float) $line['subtotal'];
        }
        return $total;
    }
}
