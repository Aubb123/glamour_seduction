<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Products\Suppliers\Documents\StoreProductSupplierDocumentRequest;
use App\Http\Requests\V1\Products\Suppliers\Documents\UpdateProductSupplierDocumentRequest;
use App\Models\CloudFile;
use App\Models\ProductSupplier;
use App\Models\ProductSupplierDocument;
use App\Services\V1\Controllers\ProductSupplierDocumentService;
use App\Traits\LogActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function __;

class ProductSupplierDocumentController extends Controller
{
    use LogActivity;

    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-controller.supplier-documents';

    // Injection de dépendance du service de gestion des documents
    public function __construct(protected ProductSupplierDocumentService $productSupplierDocumentService) {}

    // ─────────────────────────────────────────────
    // INDEX (global : tous les documents, tous fournisseurs)
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_index(): View
    {
        try {

            $documents = ProductSupplierDocument::with('supplier')
                ->withCount(['audits', 'activityLogs', 'cloudFiles'])
                ->orderBy('created_at', 'desc')
                ->get();

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.index', context: ['count' => $documents->count()], message: null, activity: __("{$this->backendLangPath}.index.success_list"), is_success: true);

            return view('v1.backend.pages.products.suppliers.documents.index', compact('documents'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.index', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.index.error_list"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_create(Request $request): View
    {
        $supplier = ProductSupplier::where('uuid', $request->query('supplier'))->firstOrFail();

        try {

            $supplier->load(['division', 'currency']);

            $cloudPlatforms = getActiveCloudPlatforms();

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.create', context: ['supplier_uuid' => $supplier->uuid], message: null, activity: __("{$this->backendLangPath}.create.success", ['name' => $supplier->display_name]), is_success: true, loggable: $supplier);

            return view('v1.backend.pages.products.suppliers.documents.create', compact('supplier', 'cloudPlatforms'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.create', context: ['supplier_uuid' => $supplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.create.error", ['uuid' => $supplier->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_store(StoreProductSupplierDocumentRequest $request): RedirectResponse
    {
        $supplier = ProductSupplier::where('uuid', $request->query('supplier'))->firstOrFail();

        try {

            $document = $this->productSupplierDocumentService->backend_supplier_documents_store($supplier, $request->validated());

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.store', context: ['supplier_uuid' => $supplier->uuid, 'document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.store.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return redirect()->route('backend.product-supplier-documents.show', ['productSupplierDocument' => $document->uuid])->with('success', __("{$this->backendLangPath}.store.flash_success", ['name' => $documentLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.store', context: ['supplier_uuid' => $supplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.store', context: ['supplier_uuid' => $supplier->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.store.error"), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.store.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_show(ProductSupplierDocument $productSupplierDocument): View
    {
        try {

            $document = $productSupplierDocument;

            $supplier = $document->supplier;

            $document->loadCount(['audits', 'activityLogs'])->loadCount(['cloudFiles']);

            $files = $document->cloudFiles
                ->sortBy(fn ($file) => $file->metadata['page'] ?? 0)
                ->values();

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.show', context: ['supplier_uuid' => $supplier?->uuid, 'document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.show.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return view('v1.backend.pages.products.suppliers.documents.show', compact('supplier', 'document', 'files'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.show', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.show.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_edit(ProductSupplierDocument $productSupplierDocument): View
    {
        try {

            $document = $productSupplierDocument;

            $supplier = $document->supplier;

            $cloudPlatforms = getActiveCloudPlatforms();

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.edit', context: ['supplier_uuid' => $supplier?->uuid, 'document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.edit.success", ['name' => $supplier?->display_name]), is_success: true, loggable: $document);

            return view('v1.backend.pages.products.suppliers.documents.edit', compact('supplier', 'document', 'cloudPlatforms'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.edit', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.edit.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_update(UpdateProductSupplierDocumentRequest $request, ProductSupplierDocument $productSupplierDocument): RedirectResponse
    {
        try {

            $document = $productSupplierDocument;

            $this->productSupplierDocumentService->backend_supplier_documents_update($document, $request->validated());

            $document->refresh()->loadCount(['audits', 'activityLogs'])->loadCount(['cloudFiles']);

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.update', context: ['document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.update.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return redirect()->route('backend.product-supplier-documents.show', ['productSupplierDocument' => $document->uuid])->with('success', __("{$this->backendLangPath}.update.flash_success", ['name' => $documentLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.update', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.warning_meta", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.update', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.update.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.update.flash_error"))->withInput();
        }
    }

    // ─────────────────────────────────────────────
    // VERIFY
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_verify(ProductSupplierDocument $productSupplierDocument): RedirectResponse
    {
        try {

            $document = $productSupplierDocument;

            $this->productSupplierDocumentService->backend_supplier_documents_verify($document);

            $document->refresh();

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.verify', context: ['document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.verify.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.verify.flash_success", ['name' => $documentLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.verify', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.verify.warning_meta", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.verify', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.verify.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.verify.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_destroy(ProductSupplierDocument $productSupplierDocument): RedirectResponse
    {
        try {

            $document = $productSupplierDocument;

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->productSupplierDocumentService->backend_supplier_documents_destroy($document);

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.destroy', context: ['document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.destroy.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return redirect()->route('backend.product-suppliers.show', ['productSupplier' => $document->supplier->uuid])->with('success', __("{$this->backendLangPath}.destroy.flash_success", ['name' => $documentLabel]));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.destroy', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.warning_meta", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.destroy', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // DESTROY FILE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_destroy_file(ProductSupplierDocument $productSupplierDocument, CloudFile $cloudFile): RedirectResponse
    {
        try {

            $document = $productSupplierDocument;

            $this->productSupplierDocumentService->backend_supplier_documents_destroy_file($document, $cloudFile);

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.destroy_file', context: ['document_uuid' => $document->uuid, 'cloud_file_uuid' => $cloudFile->uuid], message: null, activity: __("{$this->backendLangPath}.destroy_file.success"), is_success: true, loggable: $document);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.destroy_file.flash_success"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.destroy_file', context: ['document_uuid' => $productSupplierDocument->uuid, 'cloud_file_uuid' => $cloudFile->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy_file.warning_meta", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.destroy_file', context: ['document_uuid' => $productSupplierDocument->uuid, 'cloud_file_uuid' => $cloudFile->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.destroy_file.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.destroy_file.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // TRASHED (global)
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_trashed(): View
    {
        try {

            $documents = ProductSupplierDocument::onlyTrashed()
                ->with('supplier')
                ->withCount(['audits', 'activityLogs'])
                ->withCount(['cloudFiles'])
                ->orderBy('deleted_at', 'desc')
                ->get();

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.trashed', context: ['count' => $documents->count()], message: null, activity: __("{$this->backendLangPath}.trashed.success_list"), is_success: true);

            return view('v1.backend.pages.products.suppliers.documents.trashed', compact('documents'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.trashed', context: [], message: $e->getMessage(), activity: __("{$this->backendLangPath}.trashed.error_list"), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_restore(string $uuid): RedirectResponse
    {
        try {

            $document = ProductSupplierDocument::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $this->productSupplierDocumentService->backend_supplier_documents_restore($document);

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.restore', context: ['document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.restore.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.restore.flash_success", ['name' => $documentLabel]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.restore', context: ['document_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.restore', context: ['document_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.restore', context: ['document_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.restore.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.restore.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_force_destroy(string $uuid): RedirectResponse
    {
        try {

            $document = ProductSupplierDocument::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

            $documentLabel = $document->type?->label() ?? $document->type;

            $this->productSupplierDocumentService->backend_supplier_documents_force_destroy($document);

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.force_destroy', context: ['document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.force_destroy.success", ['name' => $documentLabel]), is_success: true, loggable: $document);

            return redirect()->back()->with('success', __("{$this->backendLangPath}.force_destroy.flash_success", ['name' => $documentLabel]));

        } catch (ModelNotFoundException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.force_destroy', context: ['document_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_warning"));

        } catch (\InvalidArgumentException $e) {

            $this->logActivity(type: 'warning', action: 'backend.supplier-documents.force_destroy', context: ['document_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.warning_meta", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.force_destroy', context: ['document_uuid' => $uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.force_destroy.error", ['uuid' => $uuid]), is_success: false);

            return redirect()->back()->with('error', __("{$this->backendLangPath}.force_destroy.flash_error"));
        }
    }

    // ─────────────────────────────────────────────
    // AUDITS
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_audits(ProductSupplierDocument $productSupplierDocument): View
    {
        try {

            $document = $productSupplierDocument;

            $supplier = $document->supplier;

            $document->loadCount(['audits', 'activityLogs'])->loadCount(['cloudFiles']);

            $audits = $document->auditsWithTranslations()->with(['user', 'auditable'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.audits', context: ['supplier_uuid' => $supplier?->uuid, 'document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.audits.success", ['name' => $supplier?->display_name]), is_success: true, loggable: $document);

            return view('v1.backend.pages.products.suppliers.documents.others.audits', compact('supplier', 'document', 'audits'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.audits', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.audits.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            abort(500);
        }
    }

    // ─────────────────────────────────────────────
    // ACTIVITY LOGS
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_activity_logs(ProductSupplierDocument $productSupplierDocument): View
    {
        try {

            $document = $productSupplierDocument;

            $supplier = $document->supplier;

            $document->loadCount(['audits', 'activityLogs'])->loadCount(['cloudFiles']);

            $logs = $document->activityLogs()->with(['user'])->orderBy('created_at', 'desc')->get();

            $this->logActivity(type: 'info', action: 'backend.supplier-documents.activity-logs', context: ['supplier_uuid' => $supplier?->uuid, 'document_uuid' => $document->uuid], message: null, activity: __("{$this->backendLangPath}.activity-logs.success", ['name' => $supplier?->display_name]), is_success: true, loggable: $document);

            return view('v1.backend.pages.products.suppliers.documents.others.activity-logs', compact('supplier', 'document', 'logs'));

        } catch (\Exception $e) {

            $this->logActivity(type: 'error', action: 'backend.supplier-documents.activity-logs', context: ['document_uuid' => $productSupplierDocument->uuid], message: $e->getMessage(), activity: __("{$this->backendLangPath}.activity-logs.error", ['uuid' => $productSupplierDocument->uuid]), is_success: false);

            abort(500);
        }
    }
}