<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ClearAllTablesSeeder::class,
            CloudPlatformSeeder::class,
            CloudFolderSeeder::class,
            LangSeeder::class,
            PlatformVersionSeeder::class,
            PlatformVersionTranslationSeeder::class,
            SettingSeeder::class,
            SettingTranslationSeeder::class,
            GeoContinentSeeder::class,
            GeoContinentTranslationSeeder::class,
            CurrencySeeder::class,
            CurrencyTranslationSeeder::class,
            GeoCountrySeeder::class,
            GeoCountryTranslationSeeder::class,
            GeoDivisionTypeSeeder::class,
            GeoDivisionTypeTranslationSeeder::class,
            GeoDivisionSeeder::class,
            GeoDivisionTranslationSeeder::class,
            RoleSeeder::class,
            RoleTranslationSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,

            BlogCategorySeeder::class,
            BlogCategoryTranslationSeeder::class,
            BlogTagSeeder::class,
            BlogTagTranslationSeeder::class,
            BlogPostSeeder::class,
            BlogPostTranslationSeeder::class,
            BlogPostCommentSeeder::class,
            BlogPostCommentReplySeeder::class,

            PaymentMethodSeeder::class,

            EnterpriseSeeder::class,

            ContactSeeder::class,
            SubscribeSeeder::class,
            SubscribeHistorySeeder::class,
            FaqSeeder::class,
            FaqTranslationSeeder::class,
            GallerySeeder::class,
            GalleryTranslationSeeder::class,

            ProductCategorySeeder::class,
            ProductCategoryTranslationSeeder::class,

            ProductBrandSeeder::class,
            ProductBrandTranslationSeeder::class,
            ProductTagSeeder::class,
            ProductTagTranslationSeeder::class,
            ProductAttributeSeeder::class,
            ProductAttributeTranslationSeeder::class,
            ProductAttributeValueSeeder::class,
            ProductAttributeValueTranslationSeeder::class,
            ProductSeeder::class,
            ProductTranslationSeeder::class,
            ProductVariantSeeder::class,

            ProductWarehouseSeeder::class,
            ProductWarehouseTranslationSeeder::class,

            ProductSupplierSeeder::class,
            ProductSupplierDocumentSeeder::class,

            ProductWarehouseLocationSeeder::class,
            ProductWarehouseLocationTranslationSeeder::class,

            ProductWarehouseStockSeeder::class,
            ProductWarehouseLocationStockSeeder::class,

            ProductShopSeeder::class,
            ProductShopTranslationSeeder::class,
            ProductShopLocationSeeder::class,
            ProductShopLocationTranslationSeeder::class,

            ProductShopLocationStockSeeder::class,

            ProductShopStockSeeder::class,
        ]);

    }
}
