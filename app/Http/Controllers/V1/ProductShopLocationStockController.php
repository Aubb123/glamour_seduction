<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\ShopLocationStocks\StoreProductShopLocationStockRequest;
use App\Http\Requests\V1\Products\ShopLocationStocks\UpdateProductShopLocationStockRequest;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationStock;
use App\Models\ProductVariant;
use App\Services\V1\Controllers\ProductShopLocationStockService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class ProductShopLocationStockController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-location-stocks/messages/shop-location-stocks-messages-controller.shopLocationStocks';

    // Injection de dépendance du service de gestion des stocks par emplacement
    public function __construct(protected ProductShopLocationStockService $productShopLocationStockService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_index(): View
    {
        try {

            // Récupère tous les soldes avec leur emplacement, boutique et variante
            $stocks = ProductShopLocationStock::with(['location.shop', 'variant.product'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderByDesc('created_at')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.index', context: ['count' => $stocks->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.products.shop-location-stocks.index', compact('stocks'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_create(): View
    {
        try {

            // Emplacements dont la boutique parente est en mode « location »
            $locations = ProductShopLocation::with(['shop'])->whereHas('shop', fn ($query) => $query->where('stock_tracking_mode', 'location'))->orderBy('sort_order')->get();

            // Variantes disponibles (avec leur produit pour l'affichage)
            $variants = ProductVariant::with(['product'])->orderBy('sku')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.products.shop-location-stocks.create', compact('locations', 'variants'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_store(StoreProductShopLocationStockRequest $request): RedirectResponse
    {
        try {

            $productShopLocationStock = $this->productShopLocationStockService->backend_product_shop_location_stocks_store($request->validated());

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.store', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.store.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return redirect()->route('backend.product-shop-location-stocks.index')->with('success', __("{$this->backendLangPath}.store.flash_success", ['label' => $productShopLocationStockLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-stocks.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_show(ProductShopLocationStock $productShopLocationStock): View
    {

        try {

            $productShopLocationStock->load(['location.shop', 'variant.product'])->loadCount(['audits', 'activityLogs']);

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.show', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.show.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return view('v1.backend.pages.products.shop-location-stocks.show', compact('productShopLocationStock'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.show', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_audits(ProductShopLocationStock $productShopLocationStock): View
    {

        try {

            $productShopLocationStock->load(['location.shop', 'variant.product'])->loadCount(['audits', 'activityLogs']);

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $audits = $productShopLocationStock->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.audits', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.audits.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return view('v1.backend.pages.products.shop-location-stocks.others.audits', compact('productShopLocationStock', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.audits', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_activity_logs(ProductShopLocationStock $productShopLocationStock): View
    {

        try {

            $productShopLocationStock->load(['location.shop', 'variant.product'])->loadCount(['audits', 'activityLogs']);

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $logs = $productShopLocationStock->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.activity-logs', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return view('v1.backend.pages.products.shop-location-stocks.others.activity-logs', compact('productShopLocationStock', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.activity-logs', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_edit(ProductShopLocationStock $productShopLocationStock): View
    {

        try {

            $productShopLocationStock->load(['location.shop', 'variant.product']);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.edit', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.edit.success", ['label' => $this->stockLabel($productShopLocationStock)]), is_success: true, loggable: $productShopLocationStock);

            return view('v1.backend.pages.products.shop-location-stocks.edit', compact('productShopLocationStock'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.edit', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_update(UpdateProductShopLocationStockRequest $request, ProductShopLocationStock $productShopLocationStock): RedirectResponse
    {

        try {

            $this->productShopLocationStockService->backend_product_shop_location_stocks_update($productShopLocationStock, $request->validated());

            $changes = $productShopLocationStock->getChanges();

            $productShopLocationStock->refresh()->load(['location.shop', 'variant.product']);

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.update', context: ['stock_uuid' => $productShopLocationStock->uuid, 'changes' => $changes], message: null, activity: __("{$this->backendLangPath}.update.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return redirect()->route('backend.product-shop-location-stocks.show', ['productShopLocationStock' => $productShopLocationStock->uuid])->with('success', __("{$this->backendLangPath}.update.flash_success", ['label' => $productShopLocationStockLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-stocks.update', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.update', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_destroy(ProductShopLocationStock $productShopLocationStock): RedirectResponse
    {

        try {

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $this->productShopLocationStockService->backend_product_shop_location_stocks_destroy($productShopLocationStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.destroy', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return redirect()->route('backend.product-shop-location-stocks.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['label' => $productShopLocationStockLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-stocks.destroy', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.destroy', context: ['stock_uuid' => $productShopLocationStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $productShopLocationStock->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_trashed(): View
    {
        try {

            $stocks = ProductShopLocationStock::onlyTrashed()->with(['location.shop', 'variant.product'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderBy('deleted_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.trashed', context: ['count' => $stocks->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.products.shop-location-stocks.trashed', compact('stocks'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_restore(string $uuid): RedirectResponse
    {
        try {

            $productShopLocationStock = ProductShopLocationStock::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            restore_function($productShopLocationStock);

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.restore', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['label' => $productShopLocationStockLabel]));

        } catch (ModelNotFoundException $e) {

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.restore', context: ['stock_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $productShopLocationStock = ProductShopLocationStock::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $productShopLocationStockLabel = $this->stockLabel($productShopLocationStock);

            force_destroy_function($productShopLocationStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-stocks.force_destroy', context: ['stock_uuid' => $productShopLocationStock->uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['label' => $productShopLocationStockLabel]), is_success: true, loggable: $productShopLocationStock);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['label' => $productShopLocationStockLabel]));

        } catch (ModelNotFoundException $e) {

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-stocks.force_destroy', context: ['stock_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // STOCK LABEL (privé)
    // ─────────────────────────────────────────────
    private function stockLabel(ProductShopLocationStock $productShopLocationStock): string
    {
        $variantName = $productShopLocationStock->variant?->sku ?? '—';
        $locationName = $productShopLocationStock->location?->code ?? '—';

        return "{$variantName} @ {$locationName}";
    }
}