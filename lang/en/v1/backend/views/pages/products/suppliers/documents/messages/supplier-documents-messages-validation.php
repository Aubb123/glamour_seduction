<?php

return [
    'supplier-documents' => [
        'type' => [
            'required' => 'The document type is required.',
            'in' => 'The selected document type is invalid.',
        ],
        'number' => [
            'string' => 'The document number must be a string.',
            'max' => 'The document number may not be greater than 100 characters.',
            'unique' => 'This document number already exists for this supplier.',
        ],
        'issued_at' => [
            'date' => 'The issue date must be a valid date.',
        ],
        'expires_at' => [
            'date' => 'The expiry date must be a valid date.',
            'after_or_equal' => 'The expiry date must be the same as or after the issue date.',
        ],
        'notes' => [
            'string' => 'The notes must be a string.',
            'max' => 'The notes may not be greater than :max characters.',
        ],
        'cloud_platform_uuid' => [
            'required' => 'The cloud platform field is required.',
            'exists' => 'The selected cloud platform does not exist.',
        ],
        'files' => [
            'required' => 'At least one file is required.',
            'array' => 'The files must be an array.',
            'min' => 'At least :min file is required.',
            'max' => 'You may not upload more than :max files.',
            'file' => 'Each file must be a valid file.',
            'mimes' => 'Each file must be a PDF, JPG, PNG or WEBP.',
            'max_size' => 'Each file may not be greater than :max MB.',
        ],
    ],
];
