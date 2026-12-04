<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
use App\Services\V1\Controllers\ProductShopLocationTranslationService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class ProductShopLocationTranslationController extends Controller
{
    use LogActivity;

    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-controller.shopLocations';

    public function __construct(
        protected ProductShopLocationTranslationService $productShopLocationTranslationService
    ) {}

    // ─────────────────────────────────────────────
    // DESTROY (soft delete d'une traduction)
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_destroy(ProductShopLocationTranslation $productShopLocationTranslation): RedirectResponse
    {
        try {

            $translation = $productShopLocationTranslation;

            $this->productShopLocationTranslationService->backend_product_shop_location_translations_destroy($translation);

            $this->logActivity(type: 'info', action: 'backend.product-shop-location-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: null, activity: __("{$this->backendLangPath}.translations.destroy.success", ['uuid' => $translation->uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.translations.destroy.flash_success"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.destroy.warning_meta", ['uuid' => $translation->uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.product-shop-location-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.destroy.error", ['uuid' => $translation->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.translations.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_trashed(ProductShopLocation $productShopLocation): View
    {
        try {

            // Récupération de l'emplacement par le binding implicite sur uuid (route {productShopLocation})
            $location = $productShopLocation;

            // Récupération du titre de l'emplacement pour l'affichage (nom de la traduction active ou code si pas de traduction active)
            $locationTitle = $location->active_translation?->name ?? $location->code;

            // Récupération des traductions en corbeille pour l'emplacement donné
            $productShopLocationTranslations = ProductShopLocationTranslation::onlyTrashed()->where('location_id', $location->id)->with('lang')->get();
            
            // Journalisation de l'accès à la corbeille des traductions de l'emplacement
            $this->logActivity(type: 'info', action: 'backend.product-shop-location-translations.trashed', context: ['location_uuid' => $location->uuid], message: null, activity: __("{$this->backendLangPath}.translations.trashed.accessed", ['name' => $locationTitle]), is_success: true, loggable: $location);
            
            // Retourne la vue avec les données nécessaires pour afficher la corbeille des traductions de l'emplacement
            return view('v1.backend.pages.products.shop-locations.translations.trashed', compact('location', 'productShopLocationTranslations'));
        
        } catch (\Exception $e) {
        
            // Journalisation de l'erreur lors de l'accès à la corbeille des traductions de l'emplacement
            $this->logActivity(type: 'error', action: 'backend.product-shop-location-translations.trashed', context: ['location_uuid' => $location->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.trashed.error", ['uuid' => $location->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_restore(string $uuid): RedirectResponse
    {
        try {
            
            // Récupération de la traduction en corbeille par son UUID
            $translation = ProductShopLocationTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();
            
            // Appel du service pour restaurer la traduction
            $this->productShopLocationTranslationService->backend_product_shop_location_translations_restore($translation);
            
            // Journalisation de l'activité de restauration réussie
            $this->logActivity(type: 'info', action: 'backend.product-shop-location-translations.restore', context: ['translation_uuid' => $uuid], message: null, activity: __("{$this->backendLangPath}.translations.restore.success", ['uuid' => $uuid]), is_success: true, loggable: $translation);
            
            // Retour à la page précédente avec un message de succès    
            return back()->with('success', __("{$this->backendLangPath}.translations.restore.flash_success"));
        
        } catch (ModelNotFoundException $e) {
        
            // Journalisation de l'activité de restauration échouée (traduction non trouvée)
            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.restore.warning", ['uuid' => $uuid]), is_success: false);
            
            // Retour à la page précédente avec un message d'erreur indiquant que la traduction n'a pas été trouvée
            return back()->with('error', __("{$this->backendLangPath}.translations.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            // Journalisation de l'activité de restauration échouée (erreur de validation)
            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.restore.warning_meta", ['uuid' => $uuid]), is_success: false);
            
            // Retour à la page précédente avec un message d'erreur indiquant le problème de validation
            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {
            
            // Journalisation de l'activité de restauration échouée (erreur générale)
            $this->logActivity(type: 'error', action: 'backend.product-shop-location-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.restore.error", ['uuid' => $uuid]), is_success: false);
            
            // Retour à la page précédente avec un message d'erreur générique
            return back()->with('error', __("{$this->backendLangPath}.translations.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_force_destroy(string $uuid): RedirectResponse
    {
        try {

            // Récupération de la traduction en corbeille par son UUID
            $translation = ProductShopLocationTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();
            
            // Appel du service pour forcer la suppression de la traduction
            $this->productShopLocationTranslationService->backend_product_shop_location_translations_force_destroy($translation);
            
            // Journalisation de l'activité de suppression forcée réussie
            $this->logActivity(type: 'info', action: 'backend.product-shop-location-translations.force_destroy', context: ['translation_uuid' => $uuid], message: null, activity: __("{$this->backendLangPath}.translations.force_destroy.success", ['uuid' => $uuid]), is_success: true, loggable: $translation);
            
            // Retour à la page précédente avec un message de succès
            return back()->with('success', __("{$this->backendLangPath}.translations.force_destroy.flash_success"));

        } catch (ModelNotFoundException $e) {

            // Journalisation de l'activité de suppression forcée échouée (traduction non trouvée)
            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            // Retour à la page précédente avec un message d'erreur indiquant que la traduction n'a pas été trouvée
            return back()->with('error', __("{$this->backendLangPath}.translations.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            // Journalisation de l'activité de suppression forcée échouée (erreur de validation)
            $this->logActivity(type: 'warning', action: 'backend.product-shop-location-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            // Retour à la page précédente avec un message d'erreur indiquant le problème de validation
            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {
            
            // Journalisation de l'activité de suppression forcée échouée (erreur générale)
            $this->logActivity(type: 'error', action: 'backend.product-shop-location-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.translations.force_destroy.error", ['uuid' => $uuid]), is_success: false);
        
            // Retour à la page précédente avec un message d'erreur générique
            return back()->with('error', __("{$this->backendLangPath}.translations.force_destroy.flash_error"));

        }
    }
}