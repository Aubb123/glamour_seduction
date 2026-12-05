<?php

return [
    'suppliers' => [
        'not_found' => 'Attempt to access an unknown supplier (UUID: :uuid).',
        'index' => [
            'success' => 'Displaying the list of suppliers',
            'error' => 'Error while displaying the list of suppliers',
        ],
        'create' => [
            'success' => 'Access to the supplier creation page',
            'error' => 'Error while accessing the supplier creation page',
        ],
        'store' => [
            'success' => 'Creation of a new supplier: :name',
            'error' => 'Error while creating a supplier',
            'flash_success' => 'Supplier (:name) created successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'show' => [
            'no_name' => 'No name found',
            'success' => 'Viewing supplier details: :name',
            'warning' => 'Attempt to view an unknown supplier: :uuid',
            'error' => 'Error while viewing the supplier: :uuid',
        ],
        'edit' => [
            'success' => 'Access to the supplier edit page: :name',
            'warning' => 'Attempt to edit an unknown supplier: :uuid',
            'error' => 'Error while accessing the supplier edit page: :uuid',
        ],
        'update' => [
            'success' => 'Supplier updated in the database: :name',
            'warning' => 'Attempt to update an unknown supplier: :uuid',
            'warning_meta' => 'Business error while updating the supplier: :uuid',
            'error' => 'Error while updating the supplier: :uuid',
            'flash_success' => 'Supplier (:name) updated successfully.',
            'flash_warning' => 'Supplier not found.',
            'flash_error' => 'An error occurred.',
        ],
        'change_status' => [
            'invalid_status' => 'The selected status is invalid.',
            'success' => 'Status changed for the supplier: :name',
            'warning' => 'Attempt to change the status of an unknown supplier: :uuid',
            'warning_meta' => 'Business error while changing the supplier status: :uuid',
            'error' => 'Error while changing the supplier status: :uuid',
            'flash_success' => 'Supplier (:name) changed to the ":to" status successfully.',
            'flash_warning' => 'Supplier not found.',
            'flash_error' => 'An error occurred.',
        ],
        'destroy' => [
            'success' => 'Supplier deleted from the database: :name',
            'warning' => 'Attempt to delete an unknown supplier: :uuid',
            'warning_meta' => 'Business error while deleting the supplier: :uuid',
            'error' => 'Error while deleting the supplier: :uuid',
            'flash_success' => 'Supplier (:name) deleted successfully.',
            'flash_warning' => 'Supplier not found.',
            'flash_error' => 'An error occurred.',
            'unknown' => 'Unknown supplier',
        ],
        'trashed' => [
            'success' => 'Displaying the list of deleted suppliers',
            'error' => 'Error while displaying the list of deleted suppliers',
        ],
        'restore' => [
            'success' => 'Restoring the supplier: :name',
            'warning' => 'Attempt to restore an unknown supplier: :uuid',
            'warning_meta' => 'Business error while restoring the supplier: :uuid',
            'error' => 'Error while restoring the supplier: :uuid',
            'flash_success' => 'Supplier (:name) restored successfully.',
            'flash_warning' => 'Supplier not found.',
            'flash_error' => 'An error occurred.',
        ],
        'force_destroy' => [
            'unknown' => 'Unknown supplier',
            'success' => 'Permanently deleting the supplier: :name',
            'warning' => 'Attempt to permanently delete an unknown supplier: :uuid',
            'warning_meta' => 'Business error while permanently deleting the supplier: :uuid',
            'error' => 'Error while permanently deleting the supplier: :uuid',
            'flash_success' => 'Supplier ":name" permanently deleted successfully.',
            'flash_warning' => 'Supplier not found.',
            'flash_error' => 'An error occurred.',
        ],
        'audits' => [
            'success' => 'Viewing audits of the supplier: :name',
            'warning' => 'Attempt to view audits of an unknown supplier: :uuid',
            'error' => 'Error while viewing audits of the supplier: :uuid',
        ],
        'activity-logs' => [
            'success' => 'Viewing activity logs of the supplier: :name',
            'warning' => 'Attempt to view activity logs of an unknown supplier: :uuid',
            'error' => 'Error while viewing activity logs of the supplier: :uuid',
        ],
    ],
];
