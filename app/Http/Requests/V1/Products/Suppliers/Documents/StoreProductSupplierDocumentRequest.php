<?php

namespace App\Http\Requests\V1\Products\Suppliers\Documents;

use App\Enums\Products\Suppliers\ProductSupplierDocumentType;
use App\Models\ProductSupplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la création d'un document de fournisseur.
 *
 * Les fichiers sont validés ici (comme les images d'un produit) et seront liés
 * au document via cloud_files (relation polymorphe fileable).
 * `user_id` n'est jamais soumis : il est renseigné automatiquement par le service.
 */
class StoreProductSupplierDocumentRequest extends FormRequest
{
    /**
     * Chemin de base pour les traductions des messages de validation.
     */
    protected string $backendLangPath = 'v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-validation.supplier-documents';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // géré par middleware
    }

    public function rules(): array
    {
        $supplier = ProductSupplier::where('uuid', $this->query('supplier'))->firstOrFail();

        $maxFiles = (int) getRequiredSettingValue('max_supplier_document_files', app()->getLocale());

        return [
            'type' => ['required', Rule::in(ProductSupplierDocumentType::values())],
            'number' => ['nullable', 'string', 'max:100', Rule::unique('product_supplier_documents', 'number')->where(fn ($query) => $query->where('supplier_id', $supplier->id))],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:'.(int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale())],

            // Fichiers du document (PDF, JPG, PNG, WEBP) — pattern images produit
            'cloud_platform_uuid' => ['required', 'exists:cloud_platforms,uuid'],
            'files' => ['required', 'array', 'min:1', 'max:'.$maxFiles],
            'files.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.getMaxImageSizeKb()],
        ];
    }

    public function messages(): array
    {
        $maxFiles = (int) getRequiredSettingValue('max_supplier_document_files', app()->getLocale());

        return [
            'type.required' => __("{$this->backendLangPath}.type.required"),
            'type.in' => __("{$this->backendLangPath}.type.in"),

            'number.string' => __("{$this->backendLangPath}.number.string"),
            'number.max' => __("{$this->backendLangPath}.number.max"),
            'number.unique' => __("{$this->backendLangPath}.number.unique"),

            'issued_at.date' => __("{$this->backendLangPath}.issued_at.date"),
            'expires_at.date' => __("{$this->backendLangPath}.expires_at.date"),
            'expires_at.after_or_equal' => __("{$this->backendLangPath}.expires_at.after_or_equal"),

            'notes.string' => __("{$this->backendLangPath}.notes.string"),
            'notes.max' => __("{$this->backendLangPath}.notes.max", ['max' => (int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale())]),

            'cloud_platform_uuid.required' => __("{$this->backendLangPath}.cloud_platform_uuid.required"),
            'cloud_platform_uuid.exists' => __("{$this->backendLangPath}.cloud_platform_uuid.exists"),

            'files.required' => __("{$this->backendLangPath}.files.required"),
            'files.array' => __("{$this->backendLangPath}.files.array"),
            'files.min' => __("{$this->backendLangPath}.files.min", ['min' => 1]),
            'files.max' => __("{$this->backendLangPath}.files.max", ['max' => $maxFiles]),
            'files.*.required' => __("{$this->backendLangPath}.files.required"),
            'files.*.file' => __("{$this->backendLangPath}.files.file"),
            'files.*.mimes' => __("{$this->backendLangPath}.files.mimes"),
            'files.*.max' => __("{$this->backendLangPath}.files.max_size", ['max' => getMaxImageSizeMb()]),
        ];
    }
}
