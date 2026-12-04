<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Item Catalog Provider
    |--------------------------------------------------------------------------
    |
    | Controls which provider supplies item catalog data to the Staff
    | Budget Request module. The default 'local' provider reads from the
    | `item_catalogs` table (source system: LOCAL).
    |
    | When the Property Custodian Management System (PCMS) is integrated,
    | create a provider implementing App\Services\ItemCatalog\ItemCatalogProvider
    | and set this key to its registered name. Keep API credentials out of
    | frontend JavaScript; configure them here or via .env.
    |
    */
    'provider' => env('ITEM_CATALOG_PROVIDER', 'local'),
];
