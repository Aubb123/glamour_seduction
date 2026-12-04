<?php

namespace App\Http\Controllers\V1;

use App\Enums\Products\Shops\ProductShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\Shops\StoreProductShopRequest;
use App\Http\Requests\V1\Products\Shops\UpdateProductShopRequest;
use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\ProductShop;
use App\Models\ProductShopTranslation;
use App\Services\V1\Controllers\ProductShopService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function __;

class ProductShopController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shops/messages/shops-messages-controller.shops';

    // Injection de dépendance du service de gestion des boutiques
    public function __construct(protected ProductShopService $productShopService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_product_shops_index(): View
    {
        try {

            // Récupère toutes les boutiques avec leur traduction active, leur division et le nombre d'audits/logs
            $shops = ProductShop::withActiveTranslation()->with(['division'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs', 'locations'])->orderBy('sort_order', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shops.index', context: ['count' => $shops->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.products.shops.index', compact('shops'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_product_shops_create(): View
    {
        try {

            // Langues actives, pays et toutes les divisions pour le formulaire
            // (le pays et le dernier niveau sont filtrés côté JS).
            // Tri : par pays puis par nom de traduction active (ordre alphabétique lisible).
            $langs = getActiveLangs()['langs'];
            $countries = GeoCountry::withActiveTranslation()->orderBy('sort_order', 'asc')->get();
            $divisions = GeoDivision::withActiveTranslation()->withCount('children')->orderBy('id')->get()->sortBy(fn ($division) => $division->active_translation?->name ?? '')->sortBy(fn ($division) => $division->country_id)->values();

            $this->logActivity(type: 'info', action: 'backend.product-shops.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            $lastSortOrder = getLastSortOrder(ProductShop::class);

            return view('v1.backend.pages.products.shops.create', compact('langs', 'countries', 'divisions', 'lastSortOrder'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shops_store(StoreProductShopRequest $request): RedirectResponse
    {
        try {

            $shop = $this->productShopService->backend_product_shops_store($request->validated());

            $shopName = $shop->active_translation?->name ?? $shop->code;

            $this->logActivity(type: 'info', action: 'backend.product-shops.store', context: ['shop_uuid' => $shop->uuid, 'shop_code' => $shop->code], message: null, activity: __("{$this->backendLangPath}.store.success", ['name' => $shopName]), is_success: true, loggable: $shop);

            return redirect()->route('backend.product-shops.show', ['productShop' => $shop->uuid, 'slug' => $shop->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.store.flash_success", ['name' => $shopName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // Résolution + vérification slug (helper privé)
    // ─────────────────────────────────────────────
    private function resolveShopWithSlugCheck(ProductShop $shop, string $slug, string $action, string $langKey): ProductShop
    {
        $expectedSlug = $shop->active_translation?->slug ?? 'null';

        if ($expectedSlug !== $slug) {

            $this->logActivity(type: 'warning', action: $action, context: ['shop_uuid' => $shop->uuid, 'shop_slug' => $slug, 'expected_slug' => $expectedSlug], message: null, activity: __("{$this->backendLangPath}.{$langKey}.slug_mismatch"), is_success: false, loggable: $shop);

            abort(404);
        }

        return $shop;
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_product_shops_show(ProductShop $productShop, string $slug): View
    {
        $shop = $this->resolveShopWithSlugCheck($productShop, $slug, 'backend.product-shops.show', 'show');

        try {

            $shop->load(['translations' => fn ($query) => $query->whereNull('deleted_at')->with('lang'),'division',])->loadCount(['audits', 'activityLogs', 'locations']);

            $langs = getActiveLangs()['langs'];

            $productShopTranslations = ProductShopTranslation::onlyTrashed()->where('shop_id', $shop->id)->with('lang')->get();

            $shopName = $shop->active_translation?->name ?? __("{$this->backendLangPath}.show.no_name");

            $this->logActivity(type: 'info', action: 'backend.product-shops.show', context: ['shop_uuid' => $shop->uuid, 'shop_code' => $shop->code], message: null, activity: __("{$this->backendLangPath}.show.success", ['name' => $shopName]), is_success: true, loggable: $shop);

            return view('v1.backend.pages.products.shops.show', compact('shop', 'langs', 'productShopTranslations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.show', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $productShop->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_product_shops_audits(ProductShop $productShop, string $slug): View
    {
        $shop = $this->resolveShopWithSlugCheck($productShop, $slug, 'backend.product-shops.audits', 'audits');

        try {

            $shop->load(['translations' => fn ($query) => $query->whereNull('deleted_at')->with('lang')])->loadCount(['audits', 'activityLogs', 'locations']);

            $shopName = $shop->active_translation?->name ?? '';

            $audits = $shop->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shops.audits', context: ['shop_uuid' => $shop->uuid], message: null, activity: __("{$this->backendLangPath}.audits.success", ['name' => $shopName]), is_success: true, loggable: $shop);

            return view('v1.backend.pages.products.shops.others.audits', compact('shop', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.audits', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $productShop->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_product_shops_activity_logs(ProductShop $productShop, string $slug): View
    {
        $shop = $this->resolveShopWithSlugCheck($productShop, $slug, 'backend.product-shops.activity-logs', 'activity-logs');

        try {

            $shop->load(['translations' => fn ($query) => $query->whereNull('deleted_at')->with('lang')])->loadCount(['audits', 'activityLogs', 'locations']);

            $shopName = $shop->active_translation?->name ?? '';

            $logs = $shop->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shops.activity-logs', context: ['shop_uuid' => $shop->uuid], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['name' => $shopName]), is_success: true, loggable: $shop);

            return view('v1.backend.pages.products.shops.others.activity-logs', compact('shop', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.activity-logs', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $productShop->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // LOCATIONS (emplacements rattachés à la boutique)
    // ─────────────────────────────────────────────
    public function backend_product_shops_locations(ProductShop $productShop, string $slug): View
    {
        $shop = $this->resolveShopWithSlugCheck($productShop, $slug, 'backend.product-shops.locations', 'locations');

        try {

            // Compteurs affichés par la navigation (_show-navigation / _show-start)
            $shop->loadCount(['locations', 'audits', 'activityLogs']);

            // Emplacements de la boutique, prêts pour le tableau partagé du module emplacements
            $locations = $shop->locations()
                ->withActiveTranslation()
                ->with(['shop', 'parent'])
                ->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])
                ->orderBy('sort_order')
                ->get();

            $shopName = $shop->active_translation?->name ?? __("{$this->backendLangPath}.show.no_name");

            $this->logActivity(type: 'info', action: 'backend.product-shops.locations', context: ['shop_uuid' => $shop->uuid, 'count' => $locations->count()], message: null, activity: __("{$this->backendLangPath}.locations.success", ['name' => $shopName]), is_success: true, loggable: $shop);

            return view('v1.backend.pages.products.shops.others.locations', compact('shop', 'locations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.locations', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.locations.error", ['uuid' => $productShop->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_product_shops_edit(ProductShop $productShop): View
    {
        try {

            $langs = getActiveLangs()['langs'];
            $countries = GeoCountry::withActiveTranslation()->orderBy('sort_order', 'asc')->get();
            $divisions = GeoDivision::withActiveTranslation()->withCount('children')->orderBy('id')->get()->sortBy(fn ($division) => $division->active_translation?->name ?? '')->sortBy(fn ($division) => $division->country_id)->values();

            $shop = $productShop->load(['translations.lang', 'division']);

            $this->logActivity(type: 'info', action: 'backend.product-shops.edit', context: ['shop_uuid' => $shop->uuid], message: null, activity: __("{$this->backendLangPath}.edit.success", ['name' => $shop->active_translation?->name ?? $shop->code]), is_success: true, loggable: $shop);

            $lastSortOrder = getLastSortOrder(ProductShop::class);

            return view('v1.backend.pages.products.shops.edit', compact('shop', 'langs', 'countries', 'divisions', 'lastSortOrder'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.edit', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $productShop->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shops_update(UpdateProductShopRequest $request, ProductShop $productShop): RedirectResponse
    {
        try {

            $this->productShopService->backend_product_shops_update($productShop, $request->validated());

            $changes = $productShop->getChanges();

            $productShop->refresh()->load(['translations.lang']);

            $shopName = $productShop->active_translation?->name ?? $productShop->code;

            $this->logActivity(type: 'info', action: 'backend.product-shops.update', context: ['shop_uuid' => $productShop->uuid, 'changes' => $changes], message: null, activity: __("{$this->backendLangPath}.update.success", ['name' => $shopName]), is_success: true, loggable: $productShop);

            return redirect()->route('backend.product-shops.show', ['productShop' => $productShop->uuid, 'slug' => $productShop->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.update.flash_success", ['name' => $shopName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.update', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.update', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // CHANGE STATUS (activer / désactiver)
    // ─────────────────────────────────────────────
    public function backend_product_shops_change_status(Request $request, ProductShop $productShop): RedirectResponse
    {
        try {

            $newStatus = ProductShopStatus::tryFrom((string) $request->input('status', ''));

            if ($newStatus === null) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.change_status.invalid_status"));
            }

            $oldStatus = $productShop->status;

            $this->productShopService->backend_product_shops_change_status($productShop, $newStatus);

            $productShop->refresh()->load(['translations.lang']);

            $shopName = $productShop->active_translation?->name ?? $productShop->code;

            $this->logActivity(type: 'info', action: 'backend.product-shops.change_status', context: ['shop_uuid' => $productShop->uuid, 'old_status' => $oldStatus?->value, 'new_status' => $newStatus->value], message: null, activity: __("{$this->backendLangPath}.change_status.success", ['name' => $shopName, 'from' => $oldStatus?->label() ?? '', 'to' => $newStatus->label()]), is_success: true, loggable: $productShop);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.change_status.flash_success", ['name' => $shopName, 'to' => $newStatus->label()]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.change_status', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.change_status.warning_meta", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.change_status', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.change_status.error", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.change_status.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // SET DEFAULT
    // ─────────────────────────────────────────────
    public function backend_product_shops_set_default(ProductShop $productShop): RedirectResponse
    {
        try {

            $this->productShopService->backend_product_shops_set_default($productShop);

            $productShop->refresh()->load(['translations.lang']);

            $shopName = $productShop->active_translation?->name ?? $productShop->code;

            $this->logActivity(type: 'info', action: 'backend.product-shops.set_default', context: ['shop_uuid' => $productShop->uuid], message: null, activity: __("{$this->backendLangPath}.set_default.success", ['name' => $shopName]), is_success: true, loggable: $productShop);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.set_default.flash_success", ['name' => $shopName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.set_default', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.set_default.warning_meta", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.set_default', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.set_default.error", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.set_default.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shops_destroy(ProductShop $productShop): RedirectResponse
    {
        try {

            $shopName = $productShop->active_translation?->name ?? __("{$this->backendLangPath}.destroy.unknown");

            $this->productShopService->backend_product_shops_destroy($productShop);

            $this->logActivity(type: 'info', action: 'backend.product-shops.destroy', context: ['shop_uuid' => $productShop->uuid, 'shop_code' => $productShop->code], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['name' => $shopName]), is_success: true, loggable: $productShop);

            return redirect()->route('backend.product-shops.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['name' => $shopName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.destroy', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.destroy', context: ['shop_uuid' => $productShop->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $productShop->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_product_shops_trashed(): View
    {
        try {

            $shops = ProductShop::onlyTrashed()->withTrashedActiveTranslation()->with(['division'])->withAuditsCountTotal()->withCount(['audits', 'activityLogs', 'locations'])->orderBy('deleted_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.product-shops.trashed', context: ['count' => $shops->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.products.shops.trashed', compact('shops'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shops_restore(string $uuid): RedirectResponse
    {
        try {

            $productShop = ProductShop::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->productShopService->backend_product_shops_restore($productShop);

            $shopName = $productShop->active_translation?->name ?? $productShop->code;

            $this->logActivity(type: 'info', action: 'backend.product-shops.restore', context: ['shop_uuid' => $productShop->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['name' => $shopName]), is_success: true, loggable: $productShop);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['name' => $shopName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.restore', context: ['shop_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.restore', context: ['shop_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.restore', context: ['shop_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shops_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $productShop = ProductShop::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $shopName = $productShop->active_translation?->name ?? __("{$this->backendLangPath}.force_destroy.unknown");

            $this->productShopService->backend_product_shops_force_destroy($productShop);

            $this->logActivity(type: 'info', action: 'backend.product-shops.force_destroy', context: ['shop_uuid' => $productShop->uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['name' => $shopName]), is_success: true, loggable: $productShop);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['name' => $shopName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.force_destroy', context: ['shop_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shops.force_destroy', context: ['shop_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shops.force_destroy', context: ['shop_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}
