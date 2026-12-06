<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\Enterprise;
use App\Models\EnterpriseTranslation;
use App\Services\V1\Controllers\EnterpriseTranslationService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class EnterpriseTranslationController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/enterprises/messages/enterprises-messages-controller.enterprises.translations';

    public function __construct(
        protected EnterpriseTranslationService $enterpriseTranslationService
    ) {}

    // ─────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────
    public function backend_enterprise_translations_destroy(EnterpriseTranslation $enterpriseTranslation): RedirectResponse
    {
        try {

            $translation = $enterpriseTranslation;

            $this->enterpriseTranslationService->backend_enterprise_translations_destroy($translation);

            $this->logActivity(type: 'warning', action: 'backend.enterprise-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['uuid' => $translation->uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.destroy.flash_success"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprise-translations.destroy', context: ['translation_uuid' => $enterpriseTranslation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $enterpriseTranslation->uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprise-translations.destroy', context: ['translation_uuid' => $enterpriseTranslation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $enterpriseTranslation->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_enterprise_translations_trashed(Enterprise $enterprise): View
    {
        try {

            $trashedTranslations = EnterpriseTranslation::onlyTrashed()->where('enterprise_id', $enterprise->id)->get();

            $this->logActivity(type: 'info', action: 'backend.enterprise-translations.trashed', context: ['count' => $trashedTranslations->count(), 'enterprise_uuid' => $enterprise->uuid], message: null, activity: __("{$this->backendLangPath}.trashed.accessed", ['name' => $enterprise->active_translation?->name ?? '']), is_success: true);

            return view('v1.backend.pages.enterprises.translations.trashed', compact('trashedTranslations', 'enterprise'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprise-translations.trashed', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error", ['uuid' => $enterprise->uuid]), is_success: false);

            return abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_enterprise_translations_restore(string $uuid): RedirectResponse
    {
        try {

            $translation = EnterpriseTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->enterpriseTranslationService->backend_enterprise_translations_restore($translation);

            $this->logActivity(type: 'info', action: 'backend.enterprise-translations.restore', context: ['translation_uuid' => $translation->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['uuid' => $translation->uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.restore.flash_success"));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprise-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprise-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprise-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_enterprise_translations_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $translation = EnterpriseTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->enterpriseTranslationService->backend_enterprise_translations_force_destroy($translation);

            $this->logActivity(type: 'info', action: 'backend.enterprise-translations.force_destroy', context: ['translation_uuid' => $uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['uuid' => $uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success"));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprise-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprise-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprise-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}