<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Enterprises\StoreEnterpriseRequest;
use App\Http\Requests\V1\Enterprises\UpdateEnterpriseRequest;
use App\Models\Enterprise;
use App\Models\EnterpriseTranslation;
use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Services\V1\Controllers\EnterpriseService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function __;

class EnterpriseController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/enterprises/messages/enterprises-messages-controller.enterprises';

    public function __construct(protected EnterpriseService $enterpriseService) {}

    // ─────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────
    public function backend_enterprises_index(): View
    {
        try {

            $enterprises = Enterprise::withActiveTranslation()->with('division')->withAuditsCountTotal()->withCount(['audits', 'activityLogs'])->orderBy('code')->get();

            $this->logActivity(type: 'info', action: 'backend.enterprises.index', context: ['count' => $enterprises->count()], message: null, activity: __("{$this->backendLangPath}.index.success"), is_success: true);

            return view('v1.backend.pages.enterprises.index', compact('enterprises'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_enterprises_create(): View
    {
        try {

            $countries = GeoCountry::withActiveTranslation()->orderBy('sort_order', 'asc')->get();

            $divisions = GeoDivision::withActiveTranslation()->withCount('children')->orderBy('id')->get()->sortBy(fn ($division) => $division->active_translation?->name ?? '')->sortBy(fn ($division) => $division->country_id)->values();

            $langs = getActiveLangs()['langs'];

            $this->logActivity(type: 'info', action: 'backend.enterprises.create', context: [], message: null, activity: __("{$this->backendLangPath}.create.success"), is_success: true);

            return view('v1.backend.pages.enterprises.create', compact('countries', 'divisions', 'langs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.create', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_enterprises_store(StoreEnterpriseRequest $request): RedirectResponse
    {
        try {

            $enterprise = $this->enterpriseService->backend_enterprises_store($request->validated());

            $enterpriseName = $enterprise->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.enterprises.store', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_code' => $enterprise->code, 'enterprise_name' => $enterpriseName], message: null, activity: __("{$this->backendLangPath}.store.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return redirect()->route('backend.enterprises.show', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.store.flash_success", ['name' => $enterpriseName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.store', context: ['data' => $request->validated()], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // Résolution + vérification slug (helper privé)
    // ─────────────────────────────────────────────
    private function resolveEnterpriseWithSlugCheck(Enterprise $enterprise, string $slug, string $action, string $langKey): Enterprise
    {
        $expectedSlug = $enterprise->active_translation?->slug ?? 'null';

        if ($expectedSlug !== $slug) {

            $this->logActivity(type: 'warning', action: $action, context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_slug' => $slug, 'expected_slug' => $expectedSlug], message: null, activity: __("{$this->backendLangPath}.{$langKey}.slug_mismatch"), is_success: false, loggable: $enterprise);

            abort(404);
        }

        return $enterprise;
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_enterprises_show(Enterprise $enterprise, string $slug): View
    {
        $enterprise = $this->resolveEnterpriseWithSlugCheck($enterprise, $slug, 'backend.enterprises.show', 'show');

        try {

            $enterprise->load(['division', 'translations' => fn ($q) => $q->whereNull('deleted_at')->with('lang')])->loadCount(['audits', 'activityLogs']);

            $langs = getActiveLangs()['langs'];

            $enterpriseTranslations = EnterpriseTranslation::onlyTrashed()->where('enterprise_id', $enterprise->id)->get();

            $enterpriseName = $enterprise->active_translation?->name ?? __("{$this->backendLangPath}.show.no_name");

            $this->logActivity(type: 'info', action: 'backend.enterprises.show', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterpriseName], message: null, activity: __("{$this->backendLangPath}.show.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return view('v1.backend.pages.enterprises.show', compact('enterprise', 'langs', 'enterpriseTranslations'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.show', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $enterprise->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_enterprises_audits(Enterprise $enterprise, string $slug): View
    {
        $enterprise = $this->resolveEnterpriseWithSlugCheck($enterprise, $slug, 'backend.enterprises.audits', 'audits');

        try {

            $enterprise->load(['division'])->loadCount(['audits', 'activityLogs']);

            $enterpriseName = $enterprise->active_translation?->name ?? '';

            $audits = $enterprise->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.enterprises.audits', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterpriseName], message: null, activity: __("{$this->backendLangPath}.audits.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return view('v1.backend.pages.enterprises.others.audits', compact('enterprise', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.audits', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $enterprise->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_enterprises_activity_logs(Enterprise $enterprise, string $slug): View
    {
        $enterprise = $this->resolveEnterpriseWithSlugCheck($enterprise, $slug, 'backend.enterprises.activity-logs', 'activity-logs');

        try {

            $enterprise->load(['division'])->loadCount(['audits', 'activityLogs']);

            $enterpriseName = $enterprise->active_translation?->name ?? '';

            $logs = $enterprise->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.enterprises.activity-logs', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterpriseName], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return view('v1.backend.pages.enterprises.others.activity-logs', compact('enterprise', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.activity-logs', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $enterprise->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_enterprises_edit(Enterprise $enterprise): View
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

            $enterprise = $enterprise->load(['division', 'translations.lang']);

            $langs = getActiveLangs()['langs'];

            $this->logActivity(type: 'info', action: 'backend.enterprises.edit', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterprise->active_translation?->name], message: null, activity: __("{$this->backendLangPath}.edit.success", ['name' => $enterprise->active_translation?->name ?? '']), is_success: true, loggable: $enterprise);

            return view('v1.backend.pages.enterprises.edit', compact('enterprise', 'countries', 'divisions', 'langs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.edit', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $enterprise->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_enterprises_update(UpdateEnterpriseRequest $request, Enterprise $enterprise): RedirectResponse
    {
        try {

            $this->enterpriseService->backend_enterprises_update($enterprise, $request->validated());

            $enterprise = $enterprise->refresh()->load(['division', 'translations.lang']);

            $enterpriseName = $enterprise->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.enterprises.update', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterpriseName, 'changes' => $enterprise->getChanges()], message: null, activity: __("{$this->backendLangPath}.update.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return redirect()->route('backend.enterprises.show', ['enterprise' => $enterprise->uuid, 'slug' => $enterprise->active_translation?->slug ?? 'null'])->with('success', __("{$this->backendLangPath}.update.flash_success", ['name' => $enterpriseName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.update', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $enterprise->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.update', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $enterprise->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_enterprises_destroy(Enterprise $enterprise): RedirectResponse
    {
        try {

            $enterpriseName = $enterprise->active_translation?->name ?? __("{$this->backendLangPath}.destroy.unknown");

            $this->enterpriseService->backend_enterprises_destroy($enterprise);

            $this->logActivity(type: 'info', action: 'backend.enterprises.destroy', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_code' => $enterprise->code], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return redirect()->route('backend.enterprises.index')->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['name' => $enterpriseName]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.destroy', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $enterprise->uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.destroy', context: ['enterprise_uuid' => $enterprise->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $enterprise->uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED
    // ─────────────────────────────────────────────
    public function backend_enterprises_trashed(): View
    {
        try {

            $enterprises = Enterprise::onlyTrashed()
                ->withTrashedActiveTranslation()
                ->with('division')
                ->withAuditsCountTotal()
                ->withCount(['audits', 'activityLogs'])
                ->orderBy('deleted_at', 'desc')
                ->get();

            $this->logActivity(type: 'info', action: 'backend.enterprises.trashed', context: ['count' => $enterprises->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success"), is_success: true);

            return view('v1.backend.pages.enterprises.trashed', compact('enterprises'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_enterprises_restore(string $uuid): RedirectResponse
    {
        try {

            $enterprise = Enterprise::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->enterpriseService->backend_enterprises_restore($enterprise);

            $enterpriseName = $enterprise->active_translation?->name ?? '';

            $this->logActivity(type: 'info', action: 'backend.enterprises.restore', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterpriseName], message: null, activity: __("{$this->backendLangPath}.restore.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['name' => $enterpriseName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.restore', context: ['enterprise_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            abort(404);

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.restore', context: ['enterprise_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.restore', context: ['enterprise_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_enterprises_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $enterprise = Enterprise::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $enterpriseName = $enterprise->active_translation?->name ?? __("{$this->backendLangPath}.force_destroy.unknown");

            $this->enterpriseService->backend_enterprises_force_destroy($enterprise);

            $this->logActivity(type: 'info', action: 'backend.enterprises.force_destroy', context: ['enterprise_uuid' => $enterprise->uuid, 'enterprise_name' => $enterpriseName], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['name' => $enterpriseName]), is_success: true, loggable: $enterprise);

            return back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['name' => $enterpriseName]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.force_destroy', context: ['enterprise_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            abort(404);

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.enterprises.force_destroy', context: ['enterprise_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.force_destroy', context: ['enterprise_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }
}