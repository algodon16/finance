<?php

namespace App\Services\ItemCatalog;

use App\Models\ItemCatalog;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Provider contract for item catalog data.
 *
 * The default provider reads from the local `item_catalogs` table.
 * When the Property Custodian Management System (PCMS) is integrated,
 * a new provider implementing this contract can be bound in place of
 * the local provider without rewriting the Staff Budget Request workflow.
 */
interface ItemCatalogProvider
{
    /** Search active catalog items. */
    public function search(string $search = null, int $perPage = 25): LengthAwarePaginator;

    /** Find a single catalog item by id. */
    public function find(int $id): ?ItemCatalog;

    /** Find a single catalog item by item_code. */
    public function findByCode(string $itemCode): ?ItemCatalog;

    /** Validate that an item is active and has a usable reference price. */
    public function isValid(ItemCatalog $item): bool;

    /** Return the source system label (LOCAL | PCMS). */
    public function sourceSystem(): string;
}
