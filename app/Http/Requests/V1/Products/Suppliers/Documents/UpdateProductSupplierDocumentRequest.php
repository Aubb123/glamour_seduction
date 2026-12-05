<?php

namespace App\Http\Requests\V1\Products\Suppliers\Documents;

use App\Enums\Products\Suppliers\ProductSupplierDocumentType;
use App\Models\ProductSupplier;
use App\Models\ProductSupplierDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la mise à jour d'un document de fournisseur.
 *
 * `user_id`, `verified_by` et `verified_at` ne sont jamais modifiables ici.
 * Les fichiers sont purement additifs (comme les images d'un produit).
 */
class UpdateProductSupplierDocumentRequest extends FormRequest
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
        return true;
    }

    public function rules(): array
    {
        /** @var ProductSupplierDocument $document */
        $document = $this->route('productSupplierDocument');

        $supplierId = $document->supplier_id;

        $maxFiles = (int) getRequiredSettingValue('max_supplier_document_files', app()->getLocale());

        $rules = [
            'type' => ['required', Rule::in(ProductSupplierDocumentType::values())],
            'number' => ['nullable', 'string', 'max:100', Rule::unique('product_supplier_documents', 'number')->where(fn ($query) => $query->where('supplier_id', $supplierId))->ignore($document->id)],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:'.(int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale())],

            // Fichiers additionnels (facultatifs à la mise à jour)
            'cloud_platform_uuid' => ['nullable', 'exists:cloud_platforms,uuid'],
            'files' => ['nullable', 'array', 'max:'.$maxFiles],
            'files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.getMaxImageSizeKb()],
        ];

        return $rules;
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

            'cloud_platform_uuid.exists' => __("{$this->backendLangPath}.cloud_platform_uuid.exists"),

            'files.array' => __("{$this->backendLangPath}.files.array"),
            'files.max' => __("{$this->backendLangPath}.files.max", ['max' => $maxFiles]),
            'files.*.file' => __("{$this->backendLangPath}.files.file"),
            'files.*.mimes' => __("{$this->backendLangPath}.files.mimes"),
            'files.*.max' => __("{$this->backendLangPath}.files.max_size", ['max' => getMaxImageSizeMb()]),
        ];
    }
}
