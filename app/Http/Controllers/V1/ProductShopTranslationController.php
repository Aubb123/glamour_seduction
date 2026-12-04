<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\ProductShop;
use App\Models\ProductShopTranslation;
use App\Services\V1\Controllers\ProductShopTranslationService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class ProductShopTranslationController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shops/messages/shops-messages-controller.shops';

    public function __construct(
        protected ProductShopTranslationService $productShopTranslationService
    ) {}

    // ─────────────────────────────────────────────
    // DESTROY (soft delete d'une traduction)
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_destroy(ProductShopTranslation $productShopTranslation): RedirectResponse
    {
        try {

            // Traduction résolue par le binding implicite sur uuid (route {productShopTranslation})
            $translation = $productShopTranslation;

            $this->productShopTranslationService->backend_product_shop_translations_destroy($translation);

            $this->logActivity(type: 'info', action: 'backend.product-shop-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: null, activity: __("{$this->backendLangPath}.translations.destroy.success", ['uuid' => $translation->uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.translations.destroy.flash_success"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.destroy.warning_meta", ['uuid' => $translation->uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.destroy.error", ['uuid' => $translation->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED (Corbeille des traductions d'une boutique)
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_trashed(ProductShop $productShop): View|RedirectResponse
    {
        try {

            // Boutique résolue par le binding implicite sur uuid (route {productShop} avec ->withTrashed())
            $shop = $productShop;

            $shopTitle = $shop->active_translation?->name ?? $shop->code;

            $productShopTranslations = ProductShopTranslation::onlyTrashed()->where('shop_id', $shop->id)->with('lang')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-translations.trashed', context: ['shop_uuid' => $shop->uuid], message: null, activity: __("{$this->backendLangPath}.translations.trashed.accessed", ['name' => $shopTitle]), is_success: true, loggable: $shop);

            return view('v1.backend.pages.products.shops.translations.trashed', compact('shop', 'productShopTranslations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-translations.trashed', context: ['shop_uuid' => $shop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.trashed.error", ['uuid' => $shop->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.trashed.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_restore(string $uuid): RedirectResponse
    {
        try {

            $translation = ProductShopTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->productShopTranslationService->backend_product_shop_translations_restore($translation);

            $this->logActivity(type: 'info', action: 'backend.product-shop-translations.restore', context: ['translation_uuid' => $uuid], message: null, activity: __("{$this->backendLangPath}.translations.restore.success", ['uuid' => $uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.translations.restore.flash_success"));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.restore.warning", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.restore.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $translation = ProductShopTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->productShopTranslationService->backend_product_shop_translations_force_destroy($translation);

            $this->logActivity(type: 'info', action: 'backend.product-shop-translations.force_destroy', context: ['translation_uuid' => $uuid], message: null, activity: __("{$this->backendLangPath}.translations.force_destroy.success", ['uuid' => $uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.translations.force_destroy.flash_success"));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.force_destroy.flash_error"));
        }
    }
}
