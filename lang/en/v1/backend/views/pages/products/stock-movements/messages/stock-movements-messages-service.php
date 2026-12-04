<?php

return [
    'stockMovements' => [
        'invalid_quantity' => 'The quantity must be strictly positive.',
        'insufficient_stock' => 'The available stock is insufficient for this operation.',
        'location_forbidden' => 'A location cannot be associated with a warehouse in "warehouse" mode.',
        'location_required' => 'A location is required for a warehouse in "location" mode.',
        'location_mismatch' => 'The selected location does not belong to the indicated warehouse.',
        'same_stock' => 'The source and destination of the transfer are the same stock.',
    ],
];
