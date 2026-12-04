<?php

namespace App\Http\Requests\V1\Products\StockMovements;

use Illuminate\Foundation\Http\FormRequest;

use function __;

/**
 * Requête de validation pour un mouvement de stock (entrée, sortie, ajustement).
 */
class StoreProductStockMovementRequest extends FormRequest
{
    protected string $backendLangPath = 'v1/backend/views/pages/products/stock-movements/messages/stock-movements-messages-validation.stockMovements';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = $this->input('type');

        $rules = [
            'type' => ['required', 'in:receipt,issue,adjustment,transfer'],
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];

        if ($type === 'transfer') {
            $rules['source_warehouse_id'] = ['required', 'integer', 'exists:product_warehouses,id'];
            $rules['destination_warehouse_id'] = ['required', 'integer', 'exists:product_warehouses,id'];
            $rules['source_location_id'] = ['nullable', 'integer', 'exists:product_warehouse_locations,id'];
            $rules['destination_location_id'] = ['nullable', 'integer', 'exists:product_warehouse_locations,id'];
            $rules['quantity'] = ['required', 'integer', 'min:1'];
        } else {
            $rules['warehouse_id'] = ['required', 'integer', 'exists:product_warehouses,id'];
            $rules['location_id'] = ['nullable', 'integer', 'exists:product_warehouse_locations,id'];

            if ($type === 'adjustment') {
                $rules['quantity_delta'] = ['required', 'integer', 'not_in:0'];
            } else {
                $rules['quantity'] = ['required', 'integer', 'min:1'];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'type.required' => __("{$this->backendLangPath}.type.required"),
            'type.in' => __("{$this->backendLangPath}.type.in"),

            'product_variant_id.required' => __("{$this->backendLangPath}.product_variant_id.required"),
            'product_variant_id.integer' => __("{$this->backendLangPath}.product_variant_id.integer"),
            'product_variant_id.exists' => __("{$this->backendLangPath}.product_variant_id.exists"),

            'warehouse_id.required' => __("{$this->backendLangPath}.warehouse_id.required"),
            'warehouse_id.integer' => __("{$this->backendLangPath}.warehouse_id.integer"),
            'warehouse_id.exists' => __("{$this->backendLangPath}.warehouse_id.exists"),

            'location_id.integer' => __("{$this->backendLangPath}.location_id.integer"),
            'location_id.exists' => __("{$this->backendLangPath}.location_id.exists"),

            'source_warehouse_id.required' => __("{$this->backendLangPath}.source_warehouse_id.required"),
            'source_warehouse_id.integer' => __("{$this->backendLangPath}.source_warehouse_id.integer"),
            'source_warehouse_id.exists' => __("{$this->backendLangPath}.source_warehouse_id.exists"),

            'destination_warehouse_id.required' => __("{$this->backendLangPath}.destination_warehouse_id.required"),
            'destination_warehouse_id.integer' => __("{$this->backendLangPath}.destination_warehouse_id.integer"),
            'destination_warehouse_id.exists' => __("{$this->backendLangPath}.destination_warehouse_id.exists"),

            'source_location_id.integer' => __("{$this->backendLangPath}.source_location_id.integer"),
            'source_location_id.exists' => __("{$this->backendLangPath}.source_location_id.exists"),

            'destination_location_id.integer' => __("{$this->backendLangPath}.destination_location_id.integer"),
            'destination_location_id.exists' => __("{$this->backendLangPath}.destination_location_id.exists"),

            'quantity.required' => __("{$this->backendLangPath}.quantity.required"),
            'quantity.integer' => __("{$this->backendLangPath}.quantity.integer"),
            'quantity.min' => __("{$this->backendLangPath}.quantity.min"),

            'quantity_delta.required' => __("{$this->backendLangPath}.quantity_delta.required"),
            'quantity_delta.integer' => __("{$this->backendLangPath}.quantity_delta.integer"),
            'quantity_delta.not_in' => __("{$this->backendLangPath}.quantity_delta.not_in"),

            'reference.string' => __("{$this->backendLangPath}.reference.string"),
            'reference.max' => __("{$this->backendLangPath}.reference.max"),

            'notes.string' => __("{$this->backendLangPath}.notes.string"),
        ];
    }
}
