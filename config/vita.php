<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Vita-Origin client identity
    |--------------------------------------------------------------------------
    |
    | Client-specific configuration. Do not put secrets here. Operational
    | thresholds and regulatory values remain unset until client-approved.
    |
    */

    'brand' => env('VITA_BRAND_NAME', 'Vita-Origin'),

    'product_families' => [
        'water' => 'Drinking water',
        'electrolyte' => 'Electrolyte drinks',
        'juice' => 'Fruit juice',
        'other' => 'Other beverages',
    ],

    'default_currency' => env('VITA_CURRENCY', 'BDT'),

    'stock' => [
        // Negative available stock is forbidden unless explicitly enabled after client approval.
        'allow_negative_available' => (bool) env('VITA_ALLOW_NEGATIVE_STOCK', false),
        'default_receipt_status' => 'quarantine',
        'fefo_enabled' => true,
    ],

    'procurement' => [
        'three_way_match_tolerance_percent' => (float) env('VITA_MATCH_TOLERANCE_PERCENT', 0),
        'require_po_authorization' => true,
    ],

    'quality' => [
        // Spec limits must be entered by qualified personnel; never invent thresholds.
        'auto_release_on_production_complete' => false,
        'ai_release_forbidden' => true,
    ],

    'features' => [
        'public_checkout' => (bool) env('VITA_PUBLIC_CHECKOUT', false),
        'distributor_portal' => (bool) env('VITA_DISTRIBUTOR_PORTAL', false),
        'native_ledger' => (bool) env('VITA_NATIVE_LEDGER', false),
        'studio_assistant' => false,
        'chatbot' => false,
        'gumroad' => false,
    ],

];
