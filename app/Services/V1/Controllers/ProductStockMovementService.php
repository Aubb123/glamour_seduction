<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\Stocks\ProductStockMovementType;
use App\Enums\Products\Warehouses\ProductWarehouseStockTrackingMode;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\ProductWarehouse;
use App\Models\ProductWarehouseLocation;
use App\Models\ProductWarehouseLocationStock;
use App\Models\ProductWarehouseStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use function __;

class ProductStockMovementService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/stock-movements/messages/stock-movements-messages-service.stockMovements';

    // ─────────────────────────────────────────────
    // RECEIPT (entrée de stock)
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_receipt(array $data): ProductStockMovement
    {
        return DB::transaction(function () use ($data) {

            $warehouse = ProductWarehouse::findOrFail($data['warehouse_id']);
            $variant = ProductVariant::findOrFail($data['product_variant_id']);
            $quantity = (int) $data['quantity'];

            if ($quantity <= 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.invalid_quantity"));
            }

            // $location est null si l'entrepôt est en mode « warehouse » ; sinon, c'est un emplacement valide.
            // La fonction resolveLocation() vérifie la cohérence entre l'entrepôt et l'emplacement (si fourni).
            $location = $this->resolveLocation($data, $warehouse);

            // Verrouille le stock correspondant (entrepôt ou emplacement) pour éviter les conflits de concurrence.
            // $stock est soit un ProductWarehouseStock, soit un ProductWarehouseLocationStock. La fonction lockStock() crée le stock si nécessaire (quantité initiale à 0).
            $stock = $this->lockStock($warehouse, $location, $variant);

            $stock->quantity += $quantity;
            $stock->save();

            return $this->writeMovement(
                type: ProductStockMovementType::Receipt,
                quantityDelta: $quantity,
                warehouse: $warehouse,
                location: $location,
                variant: $variant,
                data: $data,
            );
        });
    }

    // ─────────────────────────────────────────────
    // ISSUE (sortie de stock)
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_issue(array $data): ProductStockMovement
    {
        return DB::transaction(function () use ($data) {

            $warehouse = ProductWarehouse::findOrFail($data['warehouse_id']);
            $variant = ProductVariant::findOrFail($data['product_variant_id']);
            $quantity = (int) $data['quantity'];

            if ($quantity <= 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.invalid_quantity"));
            }

            $location = $this->resolveLocation($data, $warehouse);

            $stock = $this->lockStock($warehouse, $location, $variant);

            if ($stock->quantity < $quantity) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.insufficient_stock"));
            }

            $stock->quantity -= $quantity;
            $stock->save();

            return $this->writeMovement(
                type: ProductStockMovementType::Issue,
                quantityDelta: -$quantity,
                warehouse: $warehouse,
                location: $location,
                variant: $variant,
                data: $data,
            );
        });
    }

    // ─────────────────────────────────────────────
    // TRANSFER (transfert entre deux stocks)
    // ─────────────────────────────────────────────
    public function backend_product_stock_movements_transfer(array $data): array
    {
        return DB::transaction(function () use ($data) {

            $sourceWarehouse = ProductWarehouse::findOrFail($data['source_warehouse_id']);
            $destinationWarehouse = ProductWarehouse::findOrFail($data['destination_warehouse_id']);
            $variant = ProductVariant::findOrFail($data['product_variant_id']);
            $quantity = (int) $data['quantity'];

            if ($quantity <= 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.invalid_quantity"));
            }

            $sourceLocation = $this->resolveLocation($data, $sourceWarehouse, 'source');
            $destinationLocation = $this->resolveLocation($data, $destinationWarehouse, 'destination');

            // Refuse un transfert dont la source et la destination correspondent au même stock.
            if ($this->sameStock($sourceWarehouse, $sourceLocation, $destinationWarehouse, $destinationLocation)) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.same_stock"));
            }

            // Verrouille les deux soldes dans un ordre stable pour éviter les interblocages.
            [$first, $second] = $this->sortStockKeys($sourceWarehouse, $sourceLocation, $destinationWarehouse, $destinationLocation);

            $sourceStock = $this->lockStockByKey($first, $variant);
            $destinationStock = $this->lockStockByKey($second, $variant);

            if ($sourceStock->quantity < $quantity) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.insufficient_stock"));
            }

            $sourceStock->quantity -= $quantity;
            $sourceStock->save();

            $destinationStock->quantity += $quantity;
            $destinationStock->save();

            $operationUuid = (string) Str::uuid();

            $sourceMovement = $this->writeMovement(
                type: ProductStockMovementType::Transfer,
                quantityDelta: -$quantity,
                warehouse: $sourceWarehouse,
                location: $sourceLocation,
                variant: $variant,
                data: $data,
                operationUuid: $operationUuid,
            );

            $destinationMovement = $this->writeMovement(
                type: ProductStockMovementType::Transfer,
                quantityDelta: $quantity,
                warehouse: $destinationWarehouse,
                location: $destinationLocation,
                variant: $variant,
                data: $data,
                operationUuid: $operationUuid,
            );

            return [$sourceMovement, $destinationMovement];
        });
    }

    // ─────────────────────────────────────────────
    // RESOLVE LOCATION (privé)
    // ─────────────────────────────────────────────
    private function resolveLocation(array $data, ProductWarehouse $warehouse, string $prefix = ''): ?ProductWarehouseLocation
    {
        $locationIdKey = $prefix !== '' ? "{$prefix}_location_id" : 'location_id';
        $locationId = $data[$locationIdKey] ?? null;

        // Entrepôt en mode warehouse : pas d'emplacement.
        if ($warehouse->stock_tracking_mode === ProductWarehouseStockTrackingMode::Warehouse) {
            if ($locationId !== null) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.location_forbidden"));
            }

            return null;
        }

        // Entrepôt en mode location : emplacement obligatoire et valide.
        if ($locationId === null) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.location_required"));
        }

        $location = ProductWarehouseLocation::with('warehouse')->findOrFail($locationId);

        if ((int) $location->warehouse_id !== (int) $warehouse->id) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.location_mismatch"));
        }

        return $location;
    }

    // ─────────────────────────────────────────────
    // LOCK STOCK (privé)
    // ─────────────────────────────────────────────
    private function lockStock(ProductWarehouse $warehouse, ?ProductWarehouseLocation $location, ProductVariant $variant): ProductWarehouseStock|ProductWarehouseLocationStock
    {
        if ($location !== null) {
            return ProductWarehouseLocationStock::where('location_id', $location->id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->firstOr(fn () => ProductWarehouseLocationStock::create([
                    'location_id' => $location->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => 0, // Quantité initiale à 0 si le stock n'existe pas encore
                ]));
        }

        return ProductWarehouseStock::where('warehouse_id', $warehouse->id)
            ->where('product_variant_id', $variant->id)
            ->lockForUpdate()
            ->firstOr(fn () => ProductWarehouseStock::create([
                'warehouse_id' => $warehouse->id,
                'product_variant_id' => $variant->id,
                'quantity' => 0, // Quantité initiale à 0 si le stock n'existe pas encore
            ]));
    }

    // ─────────────────────────────────────────────
    // SAME STOCK (privé)
    // ─────────────────────────────────────────────
    private function sameStock(ProductWarehouse $sourceWarehouse, ?ProductWarehouseLocation $sourceLocation, ProductWarehouse $destinationWarehouse, ?ProductWarehouseLocation $destinationLocation): bool
    {
        if ((int) $sourceWarehouse->id !== (int) $destinationWarehouse->id) {
            return false;
        }

        $sourceLocationId = $sourceLocation?->id;
        $destinationLocationId = $destinationLocation?->id;

        return $sourceLocationId === $destinationLocationId;
    }

    // ─────────────────────────────────────────────
    // SORT STOCK KEYS (privé)
    // ─────────────────────────────────────────────
    private function sortStockKeys(ProductWarehouse $sourceWarehouse, ?ProductWarehouseLocation $sourceLocation, ProductWarehouse $destinationWarehouse, ?ProductWarehouseLocation $destinationLocation): array
    {
        $sourceKey = ['warehouse_id' => $sourceWarehouse->id, 'location_id' => $sourceLocation?->id];
        $destinationKey = ['warehouse_id' => $destinationWarehouse->id, 'location_id' => $destinationLocation?->id];

        if ($sourceKey['warehouse_id'] < $destinationKey['warehouse_id']
            || ($sourceKey['warehouse_id'] === $destinationKey['warehouse_id']
                && ($sourceKey['location_id'] ?? 0) <= ($destinationKey['location_id'] ?? 0))) {
            return [$sourceKey, $destinationKey];
        }

        return [$destinationKey, $sourceKey];
    }

    // ─────────────────────────────────────────────
    // LOCK STOCK BY KEY (privé)
    // ─────────────────────────────────────────────
    private function lockStockByKey(array $key, ProductVariant $variant): ProductWarehouseStock|ProductWarehouseLocationStock
    {
        if ($key['location_id'] !== null) {
            return ProductWarehouseLocationStock::where('location_id', $key['location_id'])
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->firstOr(fn () => ProductWarehouseLocationStock::create([
                    'location_id' => $key['location_id'],
                    'product_variant_id' => $variant->id,
                    'quantity' => 0,
                ]));
        }

        return ProductWarehouseStock::where('warehouse_id', $key['warehouse_id'])
            ->where('product_variant_id', $variant->id)
            ->lockForUpdate()
            ->firstOr(fn () => ProductWarehouseStock::create([
                'warehouse_id' => $key['warehouse_id'],
                'product_variant_id' => $variant->id,
                'quantity' => 0,
            ]));
    }

    // ─────────────────────────────────────────────
    // WRITE MOVEMENT (privé)
    // ─────────────────────────────────────────────
    private function writeMovement(ProductStockMovementType $type, int $quantityDelta, ProductWarehouse $warehouse, ?ProductWarehouseLocation $location, ProductVariant $variant, array $data, ?string $operationUuid = null): ProductStockMovement
    {
        return ProductStockMovement::create([
            'operation_uuid' => $operationUuid,
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'location_id' => $location?->id,
            'type' => $type,
            'quantity_delta' => $quantityDelta,
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'user_id' => $data['user_id'] ?? auth()->id(),
        ]);
    }
}
