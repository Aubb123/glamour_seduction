<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use App\Services\V1\Controllers\PaymentMethodTranslationService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class PaymentMethodTranslationController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/payments/methods/messages/payment-methods-messages-controller.payment-methods.translations';

    public function __construct(
        protected PaymentMethodTranslationService $paymentMethodTranslationService
    ) {}

    // ─────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_destroy(PaymentMethodTranslation $paymentMethodTranslation): RedirectResponse
    {
        try {

            $translation = $paymentMethodTranslation;

            $this->paymentMethodTranslationService->backend_payment_method_translations_destroy($translation);

            $this->logActivity(type: 'warning', action: 'backend.payment-method-translations.destroy', context: ['translation_uuid' => $translation->uuid], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['uuid' => $translation->uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.destroy.flash_success"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-method-translations.destroy', context: ['translation_uuid' => $paymentMethodTranslation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $paymentMethodTranslation->uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-method-translations.destroy', context: ['translation_uuid' => $paymentMethodTranslation->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $paymentMethodTranslation->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_trashed(PaymentMethod $paymentMethod): View
    {
        try {

            $trashedTranslations = PaymentMethodTranslation::onlyTrashed()->where('payment_method_id', $paymentMethod->id)->get();

            $this->logActivity(type: 'info', action: 'backend.payment-method-translations.trashed', context: ['count' => $trashedTranslations->count(), 'payment_method_uuid' => $paymentMethod->uuid], message: null, activity: __("{$this->backendLangPath}.trashed.accessed", ['name' => $paymentMethod->active_translation?->name ?? '']), is_success: true);

            return view('v1.backend.pages.payments.methods.translations.trashed', compact('trashedTranslations', 'paymentMethod'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-method-translations.trashed', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_restore(string $uuid): RedirectResponse
    {
        try {

            $translation = PaymentMethodTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->paymentMethodTranslationService->backend_payment_method_translations_restore($translation);

            $this->logActivity(type: 'info', action: 'backend.payment-method-translations.restore', context: ['translation_uuid' => $translation->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['uuid' => $translation->uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.restore.flash_success"));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-method-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-method-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-method-translations.restore', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $translation = PaymentMethodTranslation::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->paymentMethodTranslationService->backend_payment_method_translations_force_destroy($translation);

            $this->logActivity(type: 'info', action: 'backend.payment-method-translations.force_destroy', context: ['translation_uuid' => $uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['uuid' => $uuid]), is_success: true, loggable: $translation);

            return back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success"));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-method-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-method-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-method-translations.force_destroy', context: ['translation_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}