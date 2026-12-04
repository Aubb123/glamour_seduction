<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\StockMovements\StoreProductStockMovementRequest;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\ProductWarehouse;
use App\Models\ProductWarehouseLocation;
use App\Services\V1\Controllers\ProductStockMovementService;
use App\Traits\LogActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class ProductStockMovementController extends Controller
{
    use LogActivity;

    protected string $backendLangPath = 'v1/backend/views/pages/products/stock-movements/messages/stock-movements-messages-controller.stockMovements';

    public function __construct(protected ProductStockMovementService $productStockMovementService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_index(): View
    {
        try {

            $query = ProductStockMovement::with(['warehouse', 'location', 'variant.product', 'user']);

            // Filtres
            if ($variantId = request()->input('variant_id')) {
                $query->forVariant((int) $variantId);
            }

            if ($warehouseId = request()->input('warehouse_id')) {
                $query->forWarehouse((int) $warehouseId);
            }

            if ($locationId = request()->input('location_id')) {
                $query->forLocation((int) $locationId);
            }

            $movements = $query->orderByDesc('created_at')->get();

            $variants = ProductVariant::with('product')->orderBy('sku')->get();
            $warehouses = ProductWarehouse::withActiveTranslation()->orderBy('sort_order')->get();
            $locations = ProductWarehouseLocation::with('warehouse')->orderBy('code')->get();

            $this->logActivity(type: 'info', action: 'backend.product-stock-movements.index', context: ['count' => $movements->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.products.stock-movements.index', compact('movements', 'variants', 'warehouses', 'locations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-stock-movements.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_create(): View
    {
        try {

            $variants = ProductVariant::with('product')->orderBy('sku')->get();
            $warehouses = ProductWarehouse::withActiveTranslation()->orderBy('sort_order')->get();
            $locations = ProductWarehouseLocation::with('warehouse')->orderBy('code')->get();

            $this->logActivity(type: 'info', action: 'backend.product-stock-movements.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.products.stock-movements.create', compact('variants', 'warehouses', 'locations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-stock-movements.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_store(StoreProductStockMovementRequest $request): RedirectResponse
    {
        try {

            $data = $request->validated();
            $type = $data['type'];

            if ($type === 'transfer') {
                $movements = $this->productStockMovementService->backend_product_stock_movements_transfer($data);
                $label = $this->movementLabel($movements[0]);
            } elseif ($type === 'adjustment') {
                $movement = $this->productStockMovementService->backend_product_stock_movements_adjustment($data);
                $label = $this->movementLabel($movement);
            } elseif ($type === 'issue') {
                $movement = $this->productStockMovementService->backend_product_stock_movements_issue($data);
                $label = $this->movementLabel($movement);
            } else {
                $movement = $this->productStockMovementService->backend_product_stock_movements_receipt($data);
                $label = $this->movementLabel($movement);
            }

            $this->logActivity(type: 'info', action: 'backend.product-stock-movements.store', context: ['type' => $type], message: null, activity: __("{$this->backendLangPath}.store.success", ['label' => $label]), is_success: true);

            return redirect()->route('backend.product-stock-movements.index')->with('success', __("{$this->backendLangPath}.store.flash_success", ['label' => $label]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-stock-movements.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-stock-movements.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_show(ProductStockMovement $productStockMovement): View
    {
        $productStockMovement->load(['warehouse', 'location', 'variant.product', 'user']);

        return view('v1.backend.pages.products.stock-movements.show', compact('productStockMovement'));
    }

    // ─────────────────────────────────────────────
    // MOVEMENT LABEL (privé)
    // ─────────────────────────────────────────────
    private function movementLabel(ProductStockMovement $movement): string
    {
        $variantName = $movement->variant?->sku ?? '—';
        $warehouseName = $movement->warehouse?->active_translation?->name ?? $movement->warehouse?->code ?? '—';
        $locationName = $movement->location?->code;

        $target = $locationName !== null ? "{$warehouseName} / {$locationName}" : $warehouseName;

        return "{$variantName} @ {$target}";
    }
}
