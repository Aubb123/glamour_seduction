<?php

namespace App\Http\Controllers\V1;

use App\Enums\Products\Suppliers\ProductSupplierStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\Suppliers\StoreProductSupplierRequest;
use App\Http\Requests\V1\Products\Suppliers\UpdateProductSupplierRequest;
use App\Models\Currency;
use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\ProductSupplier;
use App\Services\V1\Controllers\ProductSupplierService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function __;

class ProductSupplierController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/suppliers/messages/suppliers-messages-controller.suppliers';

    // Injection de dépendance du service de gestion des fournisseurs
    public function __construct(protected ProductSupplierService $productSupplierService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_index(): View
    {
        try {

            // Récupère tous les fournisseurs avec leur division, leur devise et le nombre d'audits/logs
            $suppliers = ProductSupplier::with(['division', 'currency'])
                ->withAuditsCountTotal()->withCount(['audits', 'activityLogs', 'documents'])
                ->orderBy('code', 'asc')
                ->get();

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.index', context: ['count' => $suppliers->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.products.suppliers.index', compact('suppliers'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_create(): View
    {
        try {

            // Pays, divisions et devises pour le formulaire
            // (le pays et le dernier niveau sont filtrés côté JS).
            $countries = GeoCountry::withActiveTranslation()->orderBy('sort_order', 'asc')->get();
            $divisions = GeoDivision::withActiveTranslation()
                ->withCount('children')
                ->orderBy('id')
                ->get()
                ->sortBy(fn ($division) => $division->active_translation?->name ?? '')
                ->sortBy(fn ($division) => $division->country_id)
                ->values();
            $currencies = Currency::withActiveTranslation()->orderBy('sort_order', 'asc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.products.suppliers.create', compact('countries', 'divisions', 'currencies'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_store(StoreProductSupplierRequest $request): RedirectResponse
    {
        try {

            $supplier = $this->productSupplierService->backend_product_suppliers_store($request->validated());

            $supplierName = $supplier->display_name;

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.store', context: ['supplier_uuid' => $supplier->uuid, 'supplier_code' => $supplier->code], message: null, activity: __("{$this->backendLangPath}.store.success", ['name' => $supplierName]), is_success: true, loggable: $supplier);

            return redirect()->route('backend.product-suppliers.show', ['productSupplier' => $supplier->uuid])->with('success', __("{$this->backendLangPath}.store.flash_success", ['name' => $supplierName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_show(ProductSupplier $productSupplier): View
    {
        try {

            $supplier = $productSupplier->load(['division', 'currency'])
                ->loadCount(['audits', 'activityLogs', 'documents', 'products'])
                ->load(['documents' => fn ($query) => $query->withCount(['audits', 'activityLogs', 'cloudFiles'])->orderByDesc('created_at')]);

            $supplierName = $supplier->display_name;

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.show', context: ['supplier_uuid' => $supplier->uuid, 'supplier_code' => $supplier->code], message: null, activity: __("{$this->backendLangPath}.show.success", ['name' => $supplierName]), is_success: true, loggable: $supplier);

            return view('v1.backend.pages.products.suppliers.show', compact('supplier'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.show', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_audits(ProductSupplier $productSupplier): View
    {
        try {

            $supplier = $productSupplier->load(['division', 'currency'])->loadCount(['audits', 'activityLogs', 'documents', 'products']);

            $supplierName = $supplier->display_name;

            $audits = $supplier->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.audits', context: ['supplier_uuid' => $supplier->uuid], message: null, activity: __("{$this->backendLangPath}.audits.success", ['name' => $supplierName]), is_success: true, loggable: $supplier);

            return view('v1.backend.pages.products.suppliers.others.audits', compact('supplier', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.audits', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_activity_logs(ProductSupplier $productSupplier): View
    {
        try {

            $supplier = $productSupplier->load(['division', 'currency'])->loadCount(['audits', 'activityLogs', 'documents', 'products']);

            $supplierName = $supplier->display_name;

            $logs = $supplier->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.activity-logs', context: ['supplier_uuid' => $supplier->uuid], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['name' => $supplierName]), is_success: true, loggable: $supplier);

            return view('v1.backend.pages.products.suppliers.others.activity-logs', compact('supplier', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.activity-logs', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // PRODUCTS (liste des produits fournis par ce fournisseur)
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_products(ProductSupplier $productSupplier): View
    {
        try {

            $supplier = $productSupplier->load(['division', 'currency'])
                ->loadCount(['audits', 'activityLogs', 'documents', 'products']);

            // Produits fournis + leur traduction active + devise (pour le prix)
            $supplier->load(['products' => fn ($query) => $query->withActiveTranslation()->with('currency')]);

            // Lignes normalisées pour le partial partagé (nom + prix + action)
            $rows = $supplier->products->map(function ($product) use ($supplier) {
                return [
                    'label'      => $product->active_translation?->name ?? ('#'.$product->id),
                    'url'        => route('backend.products.show', ['product' => $product->uuid, 'slug' => $product->active_translation?->slug ?? 'null']),
                    'price'      => $product->pivot->min_price,
                    'currency'   => $product->currency,
                    'detach_url' => route('backend.products.detach_supplier', ['product' => $product->uuid, 'productSupplier' => $supplier->uuid]),
                    'detach_id'  => $product->uuid.'-'.$supplier->uuid,
                ];
            })->values()->all();

            $supplierName = $supplier->display_name;

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.products', context: ['supplier_uuid' => $supplier->uuid, 'count' => count($rows)], message: null, activity: __("{$this->backendLangPath}.products.success", ['name' => $supplierName]), is_success: true, loggable: $supplier);

            return view('v1.backend.pages.products.suppliers.others.products', compact('supplier', 'rows'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.products', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.products.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_edit(ProductSupplier $productSupplier): View
    {
        try {

            $countries = GeoCountry::withActiveTranslation()->orderBy('sort_order', 'asc')->get();
            $divisions = GeoDivision::withActiveTranslation()
                ->withCount('children')
                ->orderBy('id')
                ->get()
                ->sortBy(fn ($division) => $division->active_translation?->name ?? '')
                ->sortBy(fn ($division) => $division->country_id)
                ->values();
            $currencies = Currency::withActiveTranslation()->orderBy('sort_order', 'asc')->get();

            $supplier = $productSupplier->load(['division', 'currency']);

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.edit', context: ['supplier_uuid' => $supplier->uuid], message: null, activity: __("{$this->backendLangPath}.edit.success", ['name' => $supplier->display_name]), is_success: true, loggable: $supplier);

            return view('v1.backend.pages.products.suppliers.edit', compact('supplier', 'countries', 'divisions', 'currencies'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.edit', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_update(UpdateProductSupplierRequest $request, ProductSupplier $productSupplier): RedirectResponse
    {
        try {

            $this->productSupplierService->backend_product_suppliers_update($productSupplier, $request->validated());

            $changes = $productSupplier->getChanges();

            $productSupplier->refresh()->load(['division', 'currency']);

            $supplierName = $productSupplier->display_name;

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.update', context: ['supplier_uuid' => $productSupplier->uuid, 'changes' => $changes], message: null, activity: __("{$this->backendLangPath}.update.success", ['name' => $supplierName]), is_success: true, loggable: $productSupplier);

            return redirect()->route('backend.product-suppliers.show', ['productSupplier' => $productSupplier->uuid])->with('success', __("{$this->backendLangPath}.update.flash_success", ['name' => $supplierName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.update', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $productSupplier->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.update', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // CHANGE STATUS (activer / désactiver)
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_change_status(Request $request, ProductSupplier $productSupplier): RedirectResponse
    {
        try {

            $newStatus = ProductSupplierStatus::tryFrom((string) $request->input('status', ''));

            if ($newStatus === null) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.change_status.invalid_status"));
            }

            $oldStatus = $productSupplier->status;

            $this->productSupplierService->backend_product_suppliers_change_status($productSupplier, $newStatus);

            $productSupplier->refresh()->load(['division', 'currency']);

            $supplierName = $productSupplier->display_name;

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.change_status', context: ['supplier_uuid' => $productSupplier->uuid, 'old_status' => $oldStatus?->value, 'new_status' => $newStatus->value], message: null, activity: __("{$this->backendLangPath}.change_status.success", ['name' => $supplierName, 'from' => $oldStatus?->label() ?? '', 'to' => $newStatus->label()]), is_success: true, loggable: $productSupplier);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.change_status.flash_success", ['name' => $supplierName, 'to' => $newStatus->label()]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.change_status', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.change_status.warning_meta", ['uuid' => $productSupplier->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.change_status', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.change_status.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.change_status.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_destroy(ProductSupplier $productSupplier): RedirectResponse
    {
        try {

            $supplierName = $productSupplier->display_name;

            $this->productSupplierService->backend_product_suppliers_destroy($productSupplier);

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.destroy', context: ['supplier_uuid' => $productSupplier->uuid, 'supplier_code' => $productSupplier->code], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['name' => $supplierName]), is_success: true, loggable: $productSupplier);

            return redirect()->route('backend.product-suppliers.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['name' => $supplierName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.destroy', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $productSupplier->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.destroy', context: ['supplier_uuid' => $productSupplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $productSupplier->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_trashed(): View
    {
        try {

            $suppliers = ProductSupplier::onlyTrashed()->with(['division', 'currency'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs', 'documents'])->orderBy('deleted_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.trashed', context: ['count' => $suppliers->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.products.suppliers.trashed', compact('suppliers'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_restore(string $uuid): RedirectResponse
    {
        try {

            $productSupplier = ProductSupplier::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->productSupplierService->backend_product_suppliers_restore($productSupplier);

            $supplierName = $productSupplier->display_name;

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.restore', context: ['supplier_uuid' => $productSupplier->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['name' => $supplierName]), is_success: true, loggable: $productSupplier);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['name' => $supplierName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.restore', context: ['supplier_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.restore', context: ['supplier_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.restore', context: ['supplier_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $productSupplier = ProductSupplier::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $supplierName = $productSupplier->display_name;

            $this->productSupplierService->backend_product_suppliers_force_destroy($productSupplier);

            $this->logActivity(type: 'info', action: 'backend.product-suppliers.force_destroy', context: ['supplier_uuid' => $productSupplier->uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['name' => $supplierName]), is_success: true, loggable: $productSupplier);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['name' => $supplierName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.force_destroy', context: ['supplier_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-suppliers.force_destroy', context: ['supplier_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-suppliers.force_destroy', context: ['supplier_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}
