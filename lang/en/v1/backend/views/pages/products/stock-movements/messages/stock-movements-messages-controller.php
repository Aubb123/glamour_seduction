<?php

return [
    'stockMovements' => [
        'index' => [
            'success' => 'Displaying the stock movements list',
            'error' => 'Error while displaying the stock movements list',
        ],
        'create' => [
            'success' => 'Accessing the stock movement creation page',
            'error' => 'Error while accessing the stock movement creation page',
        ],
        'store' => [
            'success' => 'Creating a stock movement: :label',
            'error' => 'Error while creating a stock movement',
            'flash_success' => 'Stock movement (:label) created successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'show' => [
            'success' => 'Viewing stock movement details: :label',
            'error' => 'Error while viewing stock movement: :uuid',
        ],
    ],
];
