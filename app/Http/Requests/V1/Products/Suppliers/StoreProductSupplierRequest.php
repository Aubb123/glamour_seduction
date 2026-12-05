<?php

namespace App\Http\Requests\V1\Products\Suppliers;

use App\Enums\Products\Suppliers\ProductSupplierStatus;
use App\Enums\Products\Suppliers\ProductSupplierType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la création d'un fournisseur de produits.
 *
 * Valide les données entrantes pour la création d'un fournisseur (product_suppliers).
 * Le `code` n'est pas soumis : il est généré automatiquement côté service (format SUP-001).
 */
class StoreProductSupplierRequest extends FormRequest
{
    /**
     * Chemin de base pour les traductions des messages de validation.
     */
    protected string $backendLangPath = 'v1/backend/views/pages/products/suppliers/messages/suppliers-messages-validation.suppliers';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // ← géré par middleware
    }

    public function rules(): array
    {
        return [
            'division_id' => ['required', 'integer', 'exists:geo_divisions,id'],
            'currency_id' => ['nullable', 'integer', 'exists:currencies,id'],

            'type' => ['required', Rule::in(ProductSupplierType::values())],
            'company_name' => ['nullable', 'string', 'max:255', 'required_if:type,company'],
            'contact_name' => ['nullable', 'string', 'max:255'],

            'city' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],

            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{6,30}$/'],
            'phone_secondary' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{6,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'url', 'max:255'],

            'default_lead_time_days' => ['nullable', 'integer', 'min:0'],

            'notes' => ['nullable', 'string', 'max:'.(int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale())],
            'additional_info' => ['nullable', 'json'],

            'status' => ['required', Rule::in(ProductSupplierStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'division_id.required' => __("{$this->backendLangPath}.division_id.required"),
            'division_id.integer' => __("{$this->backendLangPath}.division_id.integer"),
            'division_id.exists' => __("{$this->backendLangPath}.division_id.exists"),

            'currency_id.integer' => __("{$this->backendLangPath}.currency_id.integer"),
            'currency_id.exists' => __("{$this->backendLangPath}.currency_id.exists"),

            'type.required' => __("{$this->backendLangPath}.type.required"),
            'type.in' => __("{$this->backendLangPath}.type.in"),

            'company_name.required_if' => __("{$this->backendLangPath}.company_name.required_if"),
            'company_name.string' => __("{$this->backendLangPath}.company_name.string"),
            'company_name.max' => __("{$this->backendLangPath}.company_name.max"),

            'contact_name.string' => __("{$this->backendLangPath}.contact_name.string"),
            'contact_name.max' => __("{$this->backendLangPath}.contact_name.max"),

            'city.string' => __("{$this->backendLangPath}.city.string"),
            'city.max' => __("{$this->backendLangPath}.city.max"),

            'address.string' => __("{$this->backendLangPath}.address.string"),
            'address.max' => __("{$this->backendLangPath}.address.max"),

            'latitude.numeric' => __("{$this->backendLangPath}.latitude.numeric"),
            'latitude.between' => __("{$this->backendLangPath}.latitude.between"),
            'latitude.required_with' => __("{$this->backendLangPath}.latitude.required_with"),

            'longitude.numeric' => __("{$this->backendLangPath}.longitude.numeric"),
            'longitude.between' => __("{$this->backendLangPath}.longitude.between"),
            'longitude.required_with' => __("{$this->backendLangPath}.longitude.required_with"),

            'phone.string' => __("{$this->backendLangPath}.phone.string"),
            'phone.max' => __("{$this->backendLangPath}.phone.max"),
            'phone.regex' => __("{$this->backendLangPath}.phone.regex"),

            'phone_secondary.string' => __("{$this->backendLangPath}.phone_secondary.string"),
            'phone_secondary.max' => __("{$this->backendLangPath}.phone_secondary.max"),
            'phone_secondary.regex' => __("{$this->backendLangPath}.phone_secondary.regex"),

            'email.email' => __("{$this->backendLangPath}.email.email"),
            'email.max' => __("{$this->backendLangPath}.email.max"),

            'website.url' => __("{$this->backendLangPath}.website.url"),
            'website.max' => __("{$this->backendLangPath}.website.max"),

            'default_lead_time_days.integer' => __("{$this->backendLangPath}.default_lead_time_days.integer"),
            'default_lead_time_days.min' => __("{$this->backendLangPath}.default_lead_time_days.min"),

            'notes.string' => __("{$this->backendLangPath}.notes.string"),
            'notes.max' => __("{$this->backendLangPath}.notes.max", ['max' => (int) getRequiredSettingValue('max_product_supplier_notes_length', app()->getLocale())]),

            'additional_info.json' => __("{$this->backendLangPath}.additional_info.json"),

            'status.required' => __("{$this->backendLangPath}.status.required"),
            'status.in' => __("{$this->backendLangPath}.status.in"),
        ];
    }
}
