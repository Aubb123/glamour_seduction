<?php

return [
    'suppliers' => [
        'division_id' => [
            'required' => 'The division field is required.',
            'integer' => 'The division must be a valid identifier.',
            'exists' => 'The selected division does not exist.',
        ],
        'currency_id' => [
            'integer' => 'The currency must be a valid identifier.',
            'exists' => 'The selected currency does not exist.',
        ],
        'type' => [
            'required' => 'The supplier type is required.',
            'in' => 'The selected type is invalid.',
        ],
        'company_name' => [
            'required_if' => 'The company name is required when the type is "company".',
            'string' => 'The company name must be a string.',
            'max' => 'The company name may not be greater than 255 characters.',
        ],
        'contact_name' => [
            'string' => 'The contact name must be a string.',
            'max' => 'The contact name may not be greater than 255 characters.',
        ],
        'city' => [
            'string' => 'The city must be a string.',
            'max' => 'The city may not be greater than 150 characters.',
        ],
        'address' => [
            'string' => 'The address must be a string.',
            'max' => 'The address may not be greater than 255 characters.',
        ],
        'latitude' => [
            'numeric' => 'The latitude must be a number.',
            'between' => 'The latitude must be between -90 and 90.',
            'required_with' => 'The latitude is required when the longitude is provided.',
        ],
        'longitude' => [
            'numeric' => 'The longitude must be a number.',
            'between' => 'The longitude must be between -180 and 180.',
            'required_with' => 'The longitude is required when the latitude is provided.',
        ],
        'phone' => [
            'string' => 'The phone must be a string.',
            'max' => 'The phone may not be greater than 30 characters.',
            'regex' => 'The phone number format is invalid (e.g. +22997000001).',
        ],
        'phone_secondary' => [
            'string' => 'The secondary phone must be a string.',
            'max' => 'The secondary phone may not be greater than 30 characters.',
            'regex' => 'The secondary phone number format is invalid (e.g. +22997000001).',
        ],
        'email' => [
            'email' => 'The email address must be valid.',
            'max' => 'The email address may not be greater than 150 characters.',
        ],
        'website' => [
            'url' => 'The website must be a valid URL.',
            'max' => 'The website may not be greater than 255 characters.',
        ],
        'default_lead_time_days' => [
            'integer' => 'The lead time must be an integer.',
            'min' => 'The lead time may not be less than 0.',
        ],
        'notes' => [
            'string' => 'The notes must be a string.',
            'max' => 'The notes may not be greater than :max characters.',
        ],
        'additional_info' => [
            'json' => 'The additional information must be valid JSON.',
        ],
        'status' => [
            'required' => 'The supplier status is required.',
            'in' => 'The selected status is invalid.',
        ],
        'not_found' => 'The supplier was not found.',
    ],
];
