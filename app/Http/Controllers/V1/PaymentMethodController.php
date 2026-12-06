<?php

namespace App\Http\Controllers\V1;

use App\Enums\Payments\Methods\PaymentMethodDriver;
use App\Enums\Payments\Methods\PaymentMethodMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Payments\Methods\StorePaymentMethodRequest;
use App\Http\Requests\V1\Payments\Methods\UpdatePaymentMethodRequest;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use App\Services\V1\Controllers\PaymentMethodService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function __;

class PaymentMethodController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/payments/methods/messages/payment-methods-messages-controller.payment-methods';

    // Injection de dépendance du service de gestion des méthodes de paiement
    public function __construct(protected PaymentMethodService $paymentMethodService) {}

    // ═══════════════════════════════════════════════════════════════
    // BACKEND
    // ═══════════════════════════════════════════════════════════════

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_payment_methods_index(): View
    {
        try {

            // Récupère toutes les méthodes avec leur traduction active et leurs compteurs
            $paymentMethods = PaymentMethod::withActiveTranslation()->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderBy('code')->get();

            // Log de l'accès à la liste des méthodes
            $this->logActivity(type: 'info', action: 'backend.payment-methods.index', context: ['count' => $paymentMethods->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.payments.methods.index', compact('paymentMethods'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_create(): View
    {
        try {

            $langs = getActiveLangs()['langs']; // Langues actives pour les traductions

            $drivers = PaymentMethodDriver::cases(); // Liste (extensible) des drivers disponibles

            $this->logActivity(type: 'info', action: 'backend.payment-methods.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.payments.methods.create', compact('langs', 'drivers'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_store(StorePaymentMethodRequest $request): RedirectResponse
    {
        try {

            $paymentMethod = $this->paymentMethodService->backend_payment_methods_store($request->validated());

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.payment-methods.store', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName, 'code' => $paymentMethod->code], message: null, activity: __("{$this->backendLangPath}.store.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return redirect()->route('backend.payment-methods.show', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.store.flash_success", ['name' => $paymentMethodName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // Résolution + vérification slug (helper privé)
    // ─────────────────────────────────────────────
    private function resolvePaymentMethodWithSlugCheck(PaymentMethod $paymentMethod, string $slug, string $action, string $langKey): PaymentMethod
    {
        $expectedSlug = $paymentMethod->active_translation?->slug ?? 'null';

        if ($expectedSlug !== $slug) {

            $this->logActivity(type: 'warning', action: $action, context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_slug' => $slug, 'expected_slug' => $expectedSlug], message: null, activity: __("{$this->backendLangPath}.{$langKey}.slug_mismatch"), is_success: false, loggable: $paymentMethod);

            abort(404);
        }

        return $paymentMethod;
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_payment_methods_show(PaymentMethod $paymentMethod, string $slug): View
    {
        $paymentMethod = $this->resolvePaymentMethodWithSlugCheck($paymentMethod, $slug, 'backend.payment-methods.show', 'show');

        try {

            $paymentMethod->load(['translations' => fn ($q) => $q->whereNull('deleted_at')->with('lang')])->loadCount(['audits', 'activityLogs']);

            $langs = getActiveLangs()['langs'];

            // Traductions supprimées (corbeille) de cette méthode
            $paymentMethodTranslations = PaymentMethodTranslation::onlyTrashed()->where('payment_method_id', $paymentMethod->id)->get();

            $paymentMethodName = $paymentMethod->active_translation?->name ?? __("{$this->backendLangPath}.show.no_name");

            $this->logActivity(type: 'info', action: 'backend.payment-methods.show', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.show.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return view('v1.backend.pages.payments.methods.show', compact('paymentMethod', 'langs', 'paymentMethodTranslations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.show', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_payment_methods_audits(PaymentMethod $paymentMethod, string $slug): View
    {
        $paymentMethod = $this->resolvePaymentMethodWithSlugCheck($paymentMethod, $slug, 'backend.payment-methods.audits', 'audits');

        try {

            $paymentMethod->load(['translations' => fn ($q) => $q->whereNull('deleted_at')->with('lang')])->loadCount(['audits', 'activityLogs']);

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $audits = $paymentMethod->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.payment-methods.audits', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.audits.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return view('v1.backend.pages.payments.methods.others.audits', compact('paymentMethod', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.audits', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_payment_methods_activity_logs(PaymentMethod $paymentMethod, string $slug): View
    {
        $paymentMethod = $this->resolvePaymentMethodWithSlugCheck($paymentMethod, $slug, 'backend.payment-methods.activity-logs', 'activity-logs');

        try {

            $paymentMethod->load(['translations' => fn ($q) => $q->whereNull('deleted_at')->with('lang')])->loadCount(['audits', 'activityLogs']);

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $logs = $paymentMethod->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.payment-methods.activity-logs', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return view('v1.backend.pages.payments.methods.others.activity-logs', compact('paymentMethod', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.activity-logs', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_payment_methods_edit(PaymentMethod $paymentMethod): View
    {
        try {

            $langs = getActiveLangs()['langs'];

            $drivers = PaymentMethodDriver::cases();

            $paymentMethod = $paymentMethod->load(['translations.lang']);

            $this->logActivity(type: 'info', action: 'backend.payment-methods.edit', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethod->active_translation?->name], message: null, activity: __("{$this->backendLangPath}.edit.success", ['name' => $paymentMethod->active_translation?->name ?? '']), is_success: true, loggable: $paymentMethod);

            return view('v1.backend.pages.payments.methods.edit', compact('paymentMethod', 'langs', 'drivers'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.edit', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        try {

            $this->paymentMethodService->backend_payment_methods_update($paymentMethod, $request->validated());

            $paymentMethod = $paymentMethod->refresh()->load(['translations.lang']);

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.payment-methods.update', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName, 'changes' => $paymentMethod->getChanges()], message: null, activity: __("{$this->backendLangPath}.update.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return redirect()->route('backend.payment-methods.show', ['paymentMethod' => $paymentMethod->uuid, 'slug' => $paymentMethod->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.update.flash_success", ['name' => $paymentMethodName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.update', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.update', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_activate(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        try {

            $this->paymentMethodService->backend_payment_methods_activate($paymentMethod);

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.payment-methods.activate', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.activate.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return back()->with('success', __("{$this->backendLangPath}.activate.flash_success", ['name' => $paymentMethodName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.activate', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activate.warning_meta", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.activate', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activate.error"), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.activate.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DEACTIVATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_deactivate(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        try {

            $this->paymentMethodService->backend_payment_methods_deactivate($paymentMethod);

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.payment-methods.deactivate', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.deactivate.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return back()->with('success', __("{$this->backendLangPath}.deactivate.flash_success", ['name' => $paymentMethodName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.deactivate', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.deactivate.warning_meta", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.deactivate', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.deactivate.error"), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.deactivate.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // CHANGE MODE (test / live)
    // ─────────────────────────────────────────────
    public function backend_payment_methods_change_mode(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        try {

            $newMode = PaymentMethodMode::tryFrom($request->input('mode', ''));

            if ($newMode === null) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.change_mode.invalid_mode"));
            }

            $oldMode = $paymentMethod->mode;

            $this->paymentMethodService->backend_payment_methods_change_mode($paymentMethod, $newMode->value);

            $paymentMethod = $paymentMethod->refresh();
            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.payment-methods.change_mode', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName, 'old_mode' => $oldMode?->value, 'new_mode' => $newMode->value], message: null, activity: __("{$this->backendLangPath}.change_mode.success", ['name' => $paymentMethodName, 'to' => $newMode->label()]), is_success: true, loggable: $paymentMethod);

            return back()->with('success', __("{$this->backendLangPath}.change_mode.flash_success", ['name' => $paymentMethodName, 'to' => $newMode->label()]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.change_mode', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.change_mode.warning_meta", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.change_mode', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.change_mode.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.change_mode.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_payment_methods_destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        try {

            $paymentMethodName = $paymentMethod->active_translation?->name ?? __("{$this->backendLangPath}.destroy.unknown");

            $this->paymentMethodService->backend_payment_methods_destroy($paymentMethod);

            $this->logActivity(type: 'info', action: 'backend.payment-methods.destroy', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return redirect()->route('backend.payment-methods.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['name' => $paymentMethodName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.destroy', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.destroy', context: ['payment_method_uuid' => $paymentMethod->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $paymentMethod->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_payment_methods_trashed(): View
    {
        try {

            $paymentMethods = PaymentMethod::onlyTrashed()->withTrashedActiveTranslation()->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderBy('deleted_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.payment-methods.trashed', context: ['count' => $paymentMethods->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.payments.methods.trashed', compact('paymentMethods'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_restore(string $uuid): RedirectResponse
    {
        try {

            $paymentMethod = PaymentMethod::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->paymentMethodService->backend_payment_methods_restore($paymentMethod);

            $paymentMethodName = $paymentMethod->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.payment-methods.restore', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.restore.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['name' => $paymentMethodName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.restore', context: ['payment_method_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            abort(404);

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.restore', context: ['payment_method_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.restore', context: ['payment_method_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_payment_methods_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $paymentMethod = PaymentMethod::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $paymentMethodName = $paymentMethod->active_translation?->name ?? __("{$this->backendLangPath}.force_destroy.unknown");

            $this->paymentMethodService->backend_payment_methods_force_destroy($paymentMethod);

            $this->logActivity(type: 'info', action: 'backend.payment-methods.force_destroy', context: ['payment_method_uuid' => $paymentMethod->uuid, 'payment_method_name' => $paymentMethodName], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['name' => $paymentMethodName]), is_success: true, loggable: $paymentMethod);

            return back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['name' => $paymentMethodName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.force_destroy', context: ['payment_method_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            abort(404);

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.payment-methods.force_destroy', context: ['payment_method_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.force_destroy', context: ['payment_method_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}