<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\ShopStocks\StoreProductShopStockRequest;
use App\Http\Requests\V1\Products\ShopStocks\UpdateProductShopStockRequest;
use App\Models\ProductShop;
use App\Models\ProductShopStock;
use App\Models\ProductVariant;
use App\Services\V1\Controllers\ProductShopStockService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class ProductShopStockController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-stocks/messages/shop-stocks-messages-controller.shopStocks';

    // Injection de dépendance du service de gestion des stocks
    public function __construct(protected ProductShopStockService $productShopStockService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_index(): View
    {
        try {

            // Récupère tous les soldes avec leur boutique et leur variante, et le nombre d'audits/logs
            $stocks = ProductShopStock::with(['shop', 'variant.product'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderByDesc('created_at')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.index', context: ['count' => $stocks->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.products.shop-stocks.index', compact('stocks'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_create(): View
    {
        try {

            // Boutiques en mode « shop » (seules à pouvoir gérer un stock global)
            $shops = ProductShop::withActiveTranslation()
                ->where('stock_tracking_mode', 'shop')
                ->orderBy('sort_order')
                ->get();

            // Variantes disponibles (avec leur produit pour l'affichage)
            $variants = ProductVariant::with(['product'])
                ->orderBy('sku')
                ->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.products.shop-stocks.create', compact('shops', 'variants'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_store(StoreProductShopStockRequest $request): RedirectResponse
    {
        try {

            $productShopStock = $this->productShopStockService->backend_product_shop_stocks_store($request->validated());

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.store', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.store.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return redirect()->route('backend.product-shop-stocks.index')->with('success', __("{$this->backendLangPath}.store.flash_success", ['label' => $productShopStockLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-stocks.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_show(ProductShopStock $productShopStock): View
    {

        try {

            $productShopStock->load(['shop', 'variant.product'])->loadCount(['audits', 'activityLogs']);

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.show', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.show.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return view('v1.backend.pages.products.shop-stocks.show', compact('productShopStock'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.show', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $productShopStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_audits(ProductShopStock $productShopStock): View
    {

        try {

            $productShopStock->load(['shop', 'variant.product'])->loadCount(['audits', 'activityLogs']);

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $audits = $productShopStock->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.audits', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.audits.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return view('v1.backend.pages.products.shop-stocks.others.audits', compact('productShopStock', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.audits', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $productShopStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_activity_logs(ProductShopStock $productShopStock): View
    {

        try {

            $productShopStock->load(['shop', 'variant.product'])->loadCount(['audits', 'activityLogs']);

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $logs = $productShopStock->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.activity-logs', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return view('v1.backend.pages.products.shop-stocks.others.activity-logs', compact('productShopStock', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.activity-logs', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $productShopStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_edit(ProductShopStock $productShopStock): View
    {

        try {

            $productShopStock->load(['shop', 'variant.product']);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.edit', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.edit.success", ['label' => $this->stockLabel($productShopStock)]), is_success: true, loggable: $productShopStock);

            return view('v1.backend.pages.products.shop-stocks.edit', compact('productShopStock'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.edit', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $productShopStock->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_update(UpdateProductShopStockRequest $request, ProductShopStock $productShopStock): RedirectResponse
    {

        try {

            $this->productShopStockService->backend_product_shop_stocks_update($productShopStock, $request->validated());

            $changes = $productShopStock->getChanges();

            $productShopStock->refresh()->load(['shop', 'variant.product']);

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.update', context: ['stock_uuid' => $productShopStock->uuid, 'changes' => $changes], message: null, activity: __("{$this->backendLangPath}.update.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return redirect()->route('backend.product-shop-stocks.show', ['productShopStock' => $productShopStock->uuid])->with('success', __("{$this->backendLangPath}.update.flash_success", ['label' => $productShopStockLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-stocks.update', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $productShopStock->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.update', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $productShopStock->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_destroy(ProductShopStock $productShopStock): RedirectResponse
    {

        try {

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $this->productShopStockService->backend_product_shop_stocks_destroy($productShopStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.destroy', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return redirect()->route('backend.product-shop-stocks.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['label' => $productShopStockLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-stocks.destroy', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $productShopStock->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.destroy', context: ['stock_uuid' => $productShopStock->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $productShopStock->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_trashed(): View
    {
        try {

            $stocks = ProductShopStock::onlyTrashed()->with(['shop', 'variant.product'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderBy('deleted_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.trashed', context: ['count' => $stocks->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.products.shop-stocks.trashed', compact('stocks'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_restore(string $uuid): RedirectResponse
    {
        try {

            $productShopStock = ProductShopStock::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            restore_function($productShopStock);

            $productShopStockLabel = $this->stockLabel($productShopStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.restore', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['label' => $productShopStockLabel]));

        } catch (ModelNotFoundException $e) {

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.restore', context: ['stock_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $productShopStock = ProductShopStock::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $productShopStockLabel = $this->stockLabel($productShopStock);

            force_destroy_function($productShopStock);

            $this->logActivity(type: 'info', action: 'backend.product-shop-stocks.force_destroy', context: ['stock_uuid' => $productShopStock->uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['label' => $productShopStockLabel]), is_success: true, loggable: $productShopStock);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['label' => $productShopStockLabel]));

        } catch (ModelNotFoundException $e) {

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-stocks.force_destroy', context: ['stock_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // STOCK LABEL (privé)
    // ─────────────────────────────────────────────
    private function stockLabel(ProductShopStock $productShopStock): string
    {
        $variantName = $productShopStock->variant?->sku ?? '—';
        $shopName = $productShopStock->shop?->active_translation?->name ?? $productShopStock->shop?->code ?? '—';

        return "{$variantName} @ {$shopName}";
    }
}