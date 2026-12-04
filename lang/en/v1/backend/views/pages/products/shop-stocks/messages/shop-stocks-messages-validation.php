<?php

return [
    'shopStocks' => [
        'shop_id' => [
            'required' => 'The shop is required.',
            'integer' => 'The shop must be a valid identifier.',
            'exists' => 'The selected shop does not exist.',
        ],
        'product_variant_id' => [
            'required' => 'The variant is required.',
            'integer' => 'The variant must be a valid identifier.',
            'exists' => 'The selected variant does not exist.',
        ],
        'quantity' => [
            'required' => 'The quantity is required.',
            'integer' => 'The quantity must be an integer.',
            'min' => 'The quantity cannot be negative.',
        ],
    ],
];