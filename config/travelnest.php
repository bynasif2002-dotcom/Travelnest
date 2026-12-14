<?php

return [
    'pricing' => [
        'service_fee_percent' => env('TRAVELNEST_SERVICE_FEE_PERCENT', 5),
        'tax_percent' => env('TRAVELNEST_TAX_PERCENT', 15),
        'group_discount_percent' => env('TRAVELNEST_GROUP_DISCOUNT_PERCENT', 10),
        'group_min_guests' => env('TRAVELNEST_GROUP_MIN_GUESTS', 5),
        'child_price_percent' => env('TRAVELNEST_CHILD_PRICE_PERCENT', 50),
        'seasonal_start_month' => env('TRAVELNEST_SEASONAL_START_MONTH', 12),
        'seasonal_end_month' => env('TRAVELNEST_SEASONAL_END_MONTH', 2),
        'seasonal_multiplier' => env('TRAVELNEST_SEASONAL_MULTIPLIER', 1.20),
    ],
    'search' => [
        'price_tiers' => [
            'budget' => ['min' => 0, 'max' => 500],
            'mid' => ['min' => 501, 'max' => 1500],
            'premium' => ['min' => 1501, 'max' => null],
        ],
    ],
];
