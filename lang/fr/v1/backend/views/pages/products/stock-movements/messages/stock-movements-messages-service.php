<?php

return [
    'stockMovements' => [
        'invalid_quantity' => 'La quantité doit être strictement positive.',
        'insufficient_stock' => 'Le stock disponible est insuffisant pour cette opération.',
        'location_forbidden' => 'Un emplacement ne peut pas être associé à un entrepôt en mode « warehouse ».',
        'location_required' => 'Un emplacement est obligatoire pour un entrepôt en mode « location ».',
        'location_mismatch' => 'L\'emplacement sélectionné n\'appartient pas à l\'entrepôt indiqué.',
        'same_stock' => 'La source et la destination du transfert correspondent au même stock.',
    ],
];
