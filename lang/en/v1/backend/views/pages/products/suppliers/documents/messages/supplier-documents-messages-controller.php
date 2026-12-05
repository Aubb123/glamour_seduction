<?php

return [
    'supplier-documents' => [
        'resolve' => [
            'mismatch' => 'Attempt to access a document that does not belong to this supplier: :uuid',
        ],
        'index' => [
            'success' => 'Displaying the documents of the supplier :name',
            'success_list' => 'Displaying all supplier documents',
            'error' => 'Error while displaying the documents of the supplier :uuid',
            'error_list' => 'Error while displaying all supplier documents',
        ],
        'create' => [
            'success' => 'Access to the document creation page of the supplier :name',
            'error' => 'Error while accessing the document creation page of the supplier :uuid',
        ],
        'store' => [
            'success' => 'Creation of a new document: :name',
            'error' => 'Error while creating a document',
            'flash_success' => 'Document (:name) created successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'show' => [
            'success' => 'Viewing the document: :name',
            'error' => 'Error while viewing the document: :uuid',
        ],
        'edit' => [
            'success' => 'Access to the document edit page of the supplier :name',
            'error' => 'Error while accessing the document edit page: :uuid',
        ],
        'update' => [
            'success' => 'Document updated: :name',
            'warning_meta' => 'Business error while updating the document: :uuid',
            'error' => 'Error while updating the document: :uuid',
            'flash_success' => 'Document (:name) updated successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'verify' => [
            'success' => 'Verifying the document: :name',
            'warning_meta' => 'Business error while verifying the document: :uuid',
            'error' => 'Error while verifying the document: :uuid',
            'flash_success' => 'Document (:name) marked as verified successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'destroy' => [
            'success' => 'Deleting the document: :name',
            'warning_meta' => 'Business error while deleting the document: :uuid',
            'error' => 'Error while deleting the document: :uuid',
            'flash_success' => 'Document (:name) deleted successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'destroy_file' => [
            'success' => 'Removing a file from the document',
            'warning_meta' => 'Business error while removing a file from the document: :uuid',
            'error' => 'Error while removing a file from the document: :uuid',
            'flash_success' => 'File removed successfully.',
            'flash_error' => 'An error occurred.',
        ],
        'trashed' => [
            'success' => 'Displaying the trashed documents of the supplier :name',
            'success_list' => 'Displaying all trashed supplier documents',
            'error' => 'Error while displaying the trashed documents of the supplier :uuid',
            'error_list' => 'Error while displaying all trashed supplier documents',
        ],
        'restore' => [
            'success' => 'Restoring the document: :name',
            'warning' => 'Attempt to restore an unknown document: :uuid',
            'warning_meta' => 'Business error while restoring the document: :uuid',
            'error' => 'Error while restoring the document: :uuid',
            'flash_success' => 'Document (:name) restored successfully.',
            'flash_warning' => 'Document not found.',
            'flash_error' => 'An error occurred.',
        ],
        'force_destroy' => [
            'success' => 'Permanently deleting the document: :name',
            'warning' => 'Attempt to permanently delete an unknown document: :uuid',
            'warning_meta' => 'Business error while permanently deleting the document: :uuid',
            'error' => 'Error while permanently deleting the document: :uuid',
            'flash_success' => 'Document (:name) permanently deleted successfully.',
            'flash_warning' => 'Document not found.',
            'flash_error' => 'An error occurred.',
        ],
        'audits' => [
            'success' => 'Viewing the audits of the supplier :name',
            'error' => 'Error while viewing the audits of the document: :uuid',
        ],
        'activity-logs' => [
            'success' => 'Viewing the activity logs of the supplier :name',
            'error' => 'Error while viewing the activity logs of the document: :uuid',
        ],
    ],
];
