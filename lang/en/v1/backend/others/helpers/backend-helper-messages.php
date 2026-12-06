<?php

return [

    // Translated entity labels (used in the generic messages via :entity)
    'entityLabels' => [
        'country' => 'country',
        'divisionType' => 'division type',
        'division' => 'division',
        'continent' => 'continent',
        'currency' => 'currency',
        'category' => 'category',
        'tag' => 'tag',
        'post' => 'post',
        'faq' => 'FAQ',
        'gallery' => 'gallery',
        'productCategory' => 'product category',
        'productBrand' => 'product brand',
        'productTag' => 'product tag',
        'productAttribute' => 'product attribute',
        'productAttributeValue' => 'product attribute value',
        'product' => 'product',
        'warehouse' => 'warehouse',
        'warehouseLocation' => 'warehouse location',
        'shop' => 'shop',
        'shopLocation' => 'shop location',
        'role' => 'role',
        'version' => 'version',
        'paymentMethod' => 'payment method',
        'enterprise' => 'enterprise',
    ],

    'translation' => [

        // Conflict with the entity's own translation, sitting in the trash
        'trashed_conflict' => 'The name ":name" (slug ":slug") already exists in the trash for the :lang language (entity ":entity"). To update this entity, restore this translation from the trash, change the name, or permanently delete it.',

        // Conflict with ANOTHER entity (translation update / creation)
        'exists_other_active' => 'The name ":name" (slug ":slug") already exists for another entity of type ":entity" in the :lang language. To update this entity, please choose a different name.',
        'exists_other_trashed' => 'The name ":name" (slug ":slug") already exists in the trash for another entity of type ":entity" in the :lang language. To update this entity, please choose a different name, or permanently delete this trashed translation to reuse it.',

        // Conflict when restoring (restore)
        'restore_conflict_active' => 'Cannot restore this translation: the name ":name" (slug ":slug") is already used by another entity of type ":entity" in the :lang language. Permanently delete the conflicting translation or rename it before retrying.',
        'restore_conflict_trashed' => 'Cannot restore this translation: the name ":name" (slug ":slug") is already reserved in the trash by another entity of type ":entity" for the :lang language. Permanently delete that trashed translation to free the identifier.',

    ],

    // Failure to physically delete an old cloud file during replacement
    'delete_old_cloud_files' => 'Unable to delete the old cloud file ":name" from storage. The upload has been canceled to avoid leaving an orphaned file.',

    // Required configuration setting missing (no default value applied)
    'setting_not_configured' => 'The ":key" setting is not configured. Please define it in the settings before continuing.',

    // ─────────────────────────────────────────────────────────────
    // SECURITY LOCK — PARENT ENTITY DELETION
    // ─────────────────────────────────────────────────────────────
    'deleteGuard' => [

        // Grammatical info + label of each parent entity (key = short model class name)
        'entities' => [
            'GeoContinent' => [
                'label' => 'continent',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'GeoCountry' => [
                'label' => 'country',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'GeoDivisionType' => [
                'label' => 'division type',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'GeoDivision' => [
                'label' => 'division',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'Currency' => [
                'label' => 'currency',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'BlogCategory' => [
                'label' => 'category',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'BlogPost' => [
                'label' => 'post',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'BlogPostComment' => [
                'label' => 'comment',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'CloudPlatform' => [
                'label' => 'platform',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'CloudFolder' => [
                'label' => 'folder',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'Subscribe' => [
                'label' => 'subscription',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'ProductCategory' => [
                'label' => 'product category',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'ProductWarehouse' => [
                'label' => 'warehouse',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'ProductShop' => [
                'label' => 'shop',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'ProductWarehouseLocation' => [
                'label' => 'warehouse location',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
            'Shop' => [
                'label' => 'shop',
                'demonstrative' => 'this',
                'pronoun' => 'it',
                'participle' => 'linked',
                'object' => 'it',
            ],
        ],

        // Plural labels of the children (key = Eloquent relation name).
        // An entity may declare specific labels via a sub-key named after
        // its short class name (fallback to the generic labels otherwise).
        'relations' => [
            'countries' => 'countries',
            'territories' => 'territories',
            'users' => 'users',
            'posts' => 'posts',
            'comments' => 'comments',
            'replies' => 'replies',
            'folders' => 'folders',
            'files' => 'files',
            'children' => 'subfolders',
            'histories' => 'histories',
            'shopUsers' => 'staff',

            'GeoDivision' => [
                'children' => 'sub-divisions',
            ],
            'ProductCategory' => [
                'products' => 'products',
                'children' => 'subcategories',
            ],
            'ProductWarehouse' => [
                'locations' => 'locations',
            ],
            'ProductWarehouseLocation' => [
                'children' => 'sub-locations',
            ],
        ],

        // Generic message (gender handled via the entity parameters)
        'message' => 'Cannot delete :demonstrative :entity ":name" because :pronoun is :participle to :children. Please delete the :children first before attempting to delete :object.',

        // List connector for "X, Y and Z"
        'joiner' => 'and',

    ],

];
