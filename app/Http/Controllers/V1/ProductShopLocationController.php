<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\ShopLocations\StoreProductShopLocationRequest;
use App\Http\Requests\V1\Products\ShopLocations\UpdateProductShopLocationRequest;
use App\Models\ProductShop;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
use App\Services\V1\Controllers\ProductShopLocationService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function __;

class ProductShopLocationController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-controller.shopLocations';

    // Injection de dépendance du service de gestion des emplacements
    public function __construct(protected ProductShopLocationService $productShopLocationService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_index(): View
    {
        try {

            $locations = ProductShopLocation::withActiveTranslation()
                ->with(['shop', 'parent'])
                ->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])
                ->orderBy('shop_id') // Tri par boutique
                ->orderBy('sort_order') // Tri par ordre de tri
                ->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.index', context: ['count' => $locations->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.products.shop-locations.index', compact('locations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_create(): View
    {
        try {

            $langs = getActiveLangs()['langs'];
            $shops = ProductShop::withActiveTranslation()->orderBy('sort_order')->get();
            $parentLocations = ProductShopLocation::withActiveTranslation()->orderBy('sort_order')->get();

            $lastSortOrder = getLastSortOrder(ProductShopLocation::class);

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.products.shop-locations.create', compact('langs', 'shops', 'parentLocations', 'lastSortOrder'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_store(StoreProductShopLocationRequest $request): RedirectResponse
    {
        try {

            $location = $this->productShopLocationService->backend_product_shop_locations_store($request->validated());

            $locationName = $location->active_translation?->name ?? $location->code;

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.store', context: ['location_uuid' => $location->uuid, 'location_code' => $location->code], message: null, activity: __("{$this->backendLangPath}.store.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return redirect()->route('backend.product-shop-locations.show', ['productShopLocation' => $location->uuid, 'slug' => $location->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.store.flash_success", ['name' => $locationName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // Résolution + vérification slug (helper privé)
    // ─────────────────────────────────────────────
    private function resolveShopLocationWithSlugCheck(ProductShopLocation $productShopLocation, string $slug, string $action, string $langKey): ProductShopLocation
    {
        $expectedSlug = $productShopLocation->active_translation?->slug ?? 'null';

        if ($expectedSlug !== $slug) {
            // Log de l'erreur de correspondance du slug avec un message d'avertissement
            $this->logActivity(type: 'warning', action: $action, context: ['location_uuid' => $productShopLocation->uuid, 'location_slug' => $slug, 'expected_slug' => $expectedSlug], message: null, activity: __("{$this->backendLangPath}.{$langKey}.slug_mismatch"), is_success: false, loggable: $productShopLocation);

            abort(404);
        }

        return $productShopLocation;
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_show(ProductShopLocation $productShopLocation, string $slug): View
    {
        // Vérifie que le slug correspond
        $location = $this->resolveShopLocationWithSlugCheck($productShopLocation, $slug, 'backend.product-shop-locations.show', 'show');

        $shop = $location->shop;

        try {

            $location->load([
                'translations' => fn ($query) => $query->whereNull('deleted_at')->with('lang'),
                'shop',
                'parent',
            ])->loadCount(['audits', 'activityLogs']);

            $langs = getActiveLangs()['langs'];

            $productShopLocationTranslations = ProductShopLocationTranslation::onlyTrashed()
                ->where('location_id', $location->id)
                ->with('lang')
                ->get();

            $locationName = $location->active_translation?->name ?? __("{$this->backendLangPath}.show.no_name");

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.show', context: ['location_uuid' => $location->uuid, 'location_code' => $location->code], message: null, activity: __("{$this->backendLangPath}.show.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return view('v1.backend.pages.products.shop-locations.show', compact('location', 'shop', 'langs', 'productShopLocationTranslations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.show', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $location->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_audits(ProductShopLocation $productShopLocation, string $slug): View
    {
        // Vérifie que le slug correspond
        $location = $this->resolveShopLocationWithSlugCheck($productShopLocation, $slug, 'backend.product-shop-locations.audits', 'audits');

        try {

            $location->load(['translations' => fn ($query) => $query->whereNull('deleted_at')->with('lang'), 'shop', 'parent'])->loadCount(['audits', 'activityLogs']);

            $locationName = $location->active_translation?->name ?? '';

            $audits = $location->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.audits', context: ['location_uuid' => $location->uuid], message: null, activity: __("{$this->backendLangPath}.audits.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return view('v1.backend.pages.products.shop-locations.others.audits', compact('location', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.audits', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $location->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_activity_logs(ProductShopLocation $productShopLocation, string $slug): View
    {
        // Vérifie que le slug correspond
        $location = $this->resolveShopLocationWithSlugCheck($productShopLocation, $slug, 'backend.product-shop-locations.activity-logs', 'activity-logs');

        try {

            $location->load(['translations' => fn ($query) => $query->whereNull('deleted_at')->with('lang'), 'shop', 'parent'])->loadCount(['audits', 'activityLogs']);

            $locationName = $location->active_translation?->name ?? '';

            $logs = $location->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.activity-logs', context: ['location_uuid' => $location->uuid], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return view('v1.backend.pages.products.shop-locations.others.activity-logs', compact('location', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.activity-logs', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $location->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_edit(ProductShopLocation $productShopLocation): View
    {
        $shop = $productShopLocation->shop;
        $location = $productShopLocation;

        try {

            $langs = getActiveLangs()['langs'];

            // Parents candidats : même boutique, hors emplacement courant et hors descendants
            $excludedIds = [$location->id];
            $queue = [$location->id];

            // Parcours en largeur pour exclure tous les descendants de l'emplacement courant
            while ($queue !== []) {

                // $parentId prend la valeur du premier élément du tableau $queue et le supprime de ce tableau
                $parentId = array_shift($queue);

                // $children récupère tous les identifiants des emplacements dont le parent_id est égal à $parentId
                $children = ProductShopLocation::where('parent_id', $parentId)->pluck('id')->all();

                foreach ($children as $childId) {
                    if (! in_array($childId, $excludedIds, true)) {
                        $excludedIds[] = $childId;
                        $queue[] = $childId;
                    }
                }
            }

            // Récupération des emplacements parents candidats : même boutique, hors emplacement courant et hors descendants    
            $parentLocations = ProductShopLocation::withActiveTranslation()
                ->where('shop_id', $location->shop_id)
                ->whereNotIn('id', $excludedIds)
                ->orderBy('sort_order')
                ->get();

            $location->load(['translations.lang']);

            $lastSortOrder = getLastSortOrder(ProductShopLocation::class);

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.edit', context: ['location_uuid' => $location->uuid], message: null, activity: __("{$this->backendLangPath}.edit.success", ['name' => $location->active_translation?->name ?? $location->code]), is_success: true, loggable: $location);

            return view('v1.backend.pages.products.shop-locations.edit', compact('shop', 'location', 'langs', 'parentLocations', 'lastSortOrder'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.edit', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $location->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_update(UpdateProductShopLocationRequest $request, ProductShopLocation $productShopLocation): RedirectResponse
    {
        $location = $productShopLocation;

        try {

            $this->productShopLocationService->backend_product_shop_locations_update($location, $request->validated());

            $changes = $location->getChanges();

            $location->refresh()->load(['translations.lang']);

            $locationName = $location->active_translation?->name ?? $location->code;

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.update', context: ['location_uuid' => $location->uuid, 'changes' => $changes], message: null, activity: __("{$this->backendLangPath}.update.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return redirect()->route('backend.product-shop-locations.show', ['productShopLocation' => $location->uuid, 'slug' => $location->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.update.flash_success", ['name' => $locationName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.update', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $location->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.update', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $location->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_activate(Request $request, ProductShopLocation $productShopLocation): RedirectResponse
    {
        $location = $productShopLocation;

        try {

            $this->productShopLocationService->backend_product_shop_locations_activate($location);

            $locationName = $location->active_translation?->name ?? $location->code;

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.activate', context: ['location_uuid' => $location->uuid, 'location_code' => $location->code], message: null, activity: __("{$this->backendLangPath}.activate.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return back()->with('success', __("{$this->backendLangPath}.activate.flash_success", ['name' => $locationName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.activate', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activate.warning_meta", ['uuid' => $location->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.activate', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activate.error", ['uuid' => $location->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.activate.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DEACTIVATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_deactivate(Request $request, ProductShopLocation $productShopLocation): RedirectResponse
    {
        $location = $productShopLocation;

        try {

            $this->productShopLocationService->backend_product_shop_locations_deactivate($location);

            $locationName = $location->active_translation?->name ?? $location->code;

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.deactivate', context: ['location_uuid' => $location->uuid, 'location_code' => $location->code], message: null, activity: __("{$this->backendLangPath}.deactivate.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return back()->with('success', __("{$this->backendLangPath}.deactivate.flash_success", ['name' => $locationName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.deactivate', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.deactivate.warning_meta", ['uuid' => $location->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.deactivate', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.deactivate.error", ['uuid' => $location->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.deactivate.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_destroy(ProductShopLocation $productShopLocation): RedirectResponse
    {
        $location = $productShopLocation;

        try {

            $locationName = $location->active_translation?->name ?? __("{$this->backendLangPath}.destroy.unknown");

            $this->productShopLocationService->backend_product_shop_locations_destroy($location);

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.destroy', context: ['location_uuid' => $location->uuid, 'location_code' => $location->code], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return redirect()->route('backend.product-shop-locations.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['name' => $locationName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.destroy', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $location->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.destroy', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $location->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_trashed(): View
    {
        try {

            $locations = ProductShopLocation::onlyTrashed()->withTrashedActiveTranslation()->with(['shop', 'parent'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderBy('deleted_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.trashed', context: ['count' => $locations->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.products.shop-locations.trashed', compact('locations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_restore(string $uuid): RedirectResponse
    {
        try {

            $location = ProductShopLocation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->productShopLocationService->backend_product_shop_locations_restore($location);

            $locationName = $location->active_translation?->name ?? $location->code;

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.restore', context: ['location_uuid' => $location->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['name' => $locationName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.restore', context: ['location_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.restore', context: ['location_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.restore', context: ['location_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $location = ProductShopLocation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $locationName = $location->active_translation?->name ?? __("{$this->backendLangPath}.force_destroy.unknown");

            $this->productShopLocationService->backend_product_shop_locations_force_destroy($location);

            $this->logActivity(type: 'info', action: 'backend.product-shop-locations.force_destroy', context: ['location_uuid' => $location->uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['name' => $locationName]), is_success: true, loggable: $location);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['name' => $locationName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.force_destroy', context: ['location_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-locations.force_destroy', context: ['location_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.force_destroy', context: ['location_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}