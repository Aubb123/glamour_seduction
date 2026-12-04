<?php

return [
    'stockMovements' => [
        'type' => [
            'required' => 'The movement type is required.',
            'in' => 'The selected movement type is invalid.',
        ],
        'product_variant_id' => [
            'required' => 'The variant is required.',
            'integer' => 'The variant must be a valid identifier.',
            'exists' => 'The selected variant does not exist.',
        ],
        'warehouse_id' => [
            'required' => 'The warehouse is required.',
            'integer' => 'The warehouse must be a valid identifier.',
            'exists' => 'The selected warehouse does not exist.',
        ],
        'location_id' => [
            'integer' => 'The location must be a valid identifier.',
            'exists' => 'The selected location does not exist.',
        ],
        'source_warehouse_id' => [
            'required' => 'The source warehouse is required.',
            'integer' => 'The source warehouse must be a valid identifier.',
            'exists' => 'The selected source warehouse does not exist.',
        ],
        'destination_warehouse_id' => [
            'required' => 'The destination warehouse is required.',
            'integer' => 'The destination warehouse must be a valid identifier.',
            'exists' => 'The selected destination warehouse does not exist.',
        ],
        'source_location_id' => [
            'integer' => 'The source location must be a valid identifier.',
            'exists' => 'The selected source location does not exist.',
        ],
        'destination_location_id' => [
            'integer' => 'The destination location must be a valid identifier.',
            'exists' => 'The selected destination location does not exist.',
        ],
        'quantity' => [
            'required' => 'The quantity is required.',
            'integer' => 'The quantity must be an integer.',
            'min' => 'The quantity must be at least 1.',
        ],
        'quantity_delta' => [
            'required' => 'The variation is required.',
            'integer' => 'The variation must be an integer.',
            'not_in' => 'The variation cannot be zero.',
        ],
        'reference' => [
            'string' => 'The reference must be a string.',
            'max' => 'The reference may not be greater than 100 characters.',
        ],
        'notes' => [
            'string' => 'The notes must be a string.',
        ],
    ],
];
