<?php

namespace App\Http\Requests\V1\Products\ShopLocations;

use App\Enums\Products\ShopLocations\ProductShopLocationStatus;
use App\Enums\Products\ShopLocations\ProductShopLocationType;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la création d'un emplacement de boutique.
 *
 * Règles métier :
 *  - `code` et `sort_order` sont uniques PAR BOUTIQUE (corbeille incluse) ;
 *  - le `name` d'une traduction est unique PAR BOUTIQUE ET PAR LANGUE (insensible à la casse) ;
 *  - `parent_id` doit appartenir à la même boutique et ne pas être supprimé ;
 *  - un emplacement `active` exige une boutique `active`.
 */
class StoreProductShopLocationRequest extends FormRequest
{
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-validation.shopLocations';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $shopId = (int) $this->input('shop_id');

        return [
            'shop_id' => ['required', 'integer', 'exists:product_shops,id'],
            'parent_id' => ['nullable', 'integer', 'exists:product_shop_locations,id'],
            'type' => ['required', Rule::in(ProductShopLocationType::values())],
            'status' => ['required', Rule::in(ProductShopLocationStatus::values())],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('product_shop_locations', 'code')->where(fn ($query) => $query->where('shop_id', $shopId))],
            'sort_order' => ['required', 'integer', 'min:0', Rule::unique('product_shop_locations', 'sort_order')->where(fn ($query) => $query->where('shop_id', $shopId))],
            'notes' => ['nullable', 'string', 'max:'.(int) getRequiredSettingValue('max_product_shop_notes_length', app()->getLocale())],
            'translations' => ['required', 'array'],
            'translations.*.lang_id' => ['required', 'exists:langs,id'],
            'translations.*.name' => ['required', 'string', 'max:150'],
            'translations.*.description' => ['required', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {

            $translations = $this->input('translations', []);

            if (! is_array($translations)) {
                return;
            }

            $shopId = (int) $this->input('shop_id');

            $langIds = collect($translations)->pluck('lang_id')->filter();

            if ($langIds->count() !== $langIds->unique()->count()) {
                $validator->errors()->add('translations', __("{$this->backendLangPath}.translations.lang_id.duplicate"));
            }

            $this->validateParent($validator, $shopId, null);
            $this->validateTranslationNames($validator, $translations, $shopId, null);
        });
    }

    /**
     * Valide la relation parente de l'emplacement. Cette fonction vérifie que le parent existe, n'est pas supprimé, appartient à la même boutique et ne crée pas de cycle dans la hiérarchie.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @param  int  $shopId
     * @param  int|null  $locationId
     * @return void
     */
    private function validateParent($validator, int $shopId, ?int $locationId): void
    {
        // Récupère l'ID du parent depuis la requête
        $parentId = $this->input('parent_id');

        if ($parentId === null || $parentId === '') {
            return;
        }

        // Vérifie que le parent existe et appartient à la même boutique
        $parent = ProductShopLocation::withTrashed()->find((int) $parentId);

        if (! $parent) {
            $validator->errors()->add('parent_id', __("{$this->backendLangPath}.parent_id.exists"));

            return;
        }

        // Vérifie que le parent n'est pas supprimé
        if ($parent->trashed()) {
            $validator->errors()->add('parent_id', __("{$this->backendLangPath}.parent_id.trashed"));

            return;
        }

        // Vérifie que le parent appartient à la même boutique
        if ((int) $parent->shop_id !== $shopId) {
            $validator->errors()->add('parent_id', __("{$this->backendLangPath}.parent_id.same_shop"));

            return;
        }

        // Vérifie qu'il n'y a pas de cycle dans la hiérarchie des emplacements
        if ($locationId === null) {
            return;
        }

        // Vérifie que le parent n'est pas l'emplacement lui-même
        if ((int) $parent->id === $locationId) {
            $validator->errors()->add('parent_id', __("{$this->backendLangPath}.parent_id.self"));

            return;
        }

        // Vérifie qu'il n'y a pas de cycle dans la hiérarchie des emplacements
        $ancestor = $parent;
        $guard = 0;
        $maxDepth = (int) getRequiredSettingValue('max_product_warehouse_location_parent_depth', app()->getLocale());

        // Parcourt les ancêtres pour vérifier les cycles
        while ($ancestor !== null && $guard < $maxDepth) {

            // Si l'ancêtre est l'emplacement actuel, il y a un cycle
            if ((int) $ancestor->id === $locationId) {
                $validator->errors()->add('parent_id', __("{$this->backendLangPath}.parent_id.cycle"));

                return;
            }

            // Passe à l'ancêtre suivant
            $ancestor = $ancestor->parent_id ? ProductShopLocation::withTrashed()->find($ancestor->parent_id) : null;
            $guard++;
        }
    }

    private function validateTranslationNames($validator, array $translations, int $shopId, ?int $locationId): void
    {
        $seen = [];

        foreach ($translations as $key => $translation) {

            if (! is_array($translation)) {
                continue;
            }

            $langId = $translation['lang_id'] ?? null;
            $name = $translation['name'] ?? null;

            if (! $langId || $name === null || $name === '') {
                continue;
            }

            $normalized = mb_strtolower(trim((string) $name));
            $fingerprint = (string) $langId.'|'.$normalized;

            if (isset($seen[$fingerprint])) {
                $validator->errors()->add("translations.{$key}.name", __("{$this->backendLangPath}.translations.name.unique_in_shop"));

                continue;
            }

            $seen[$fingerprint] = true;

            $exists = ProductShopLocationTranslation::withTrashed()
                ->where('lang_id', $langId)
                ->whereRaw('LOWER(name) = ?', [$normalized])
                ->whereHas('location', fn ($query) => $query->withTrashed()->where('shop_id', $shopId))
                ->when($locationId !== null, fn ($query) => $query->where('location_id', '!=', $locationId))
                ->exists();

            if ($exists) {
                $validator->errors()->add("translations.{$key}.name", __("{$this->backendLangPath}.translations.name.unique_in_shop"));
            }
        }
    }

    public function messages(): array
    {
        return [
            'shop_id.required' => __("{$this->backendLangPath}.shop_id.required"),
            'shop_id.integer' => __("{$this->backendLangPath}.shop_id.integer"),
            'shop_id.exists' => __("{$this->backendLangPath}.shop_id.exists"),

            'parent_id.integer' => __("{$this->backendLangPath}.parent_id.integer"),
            'parent_id.exists' => __("{$this->backendLangPath}.parent_id.exists"),

            'type.required' => __("{$this->backendLangPath}.type.required"),
            'type.in' => __("{$this->backendLangPath}.type.in"),

            'status.required' => __("{$this->backendLangPath}.status.required"),
            'status.in' => __("{$this->backendLangPath}.status.in"),

            'code.required' => __("{$this->backendLangPath}.code.required"),
            'code.string' => __("{$this->backendLangPath}.code.string"),
            'code.max' => __("{$this->backendLangPath}.code.max"),
            'code.regex' => __("{$this->backendLangPath}.code.regex"),
            'code.unique' => __("{$this->backendLangPath}.code.unique"),

            'sort_order.required' => __("{$this->backendLangPath}.sort_order.required"),
            'sort_order.integer' => __("{$this->backendLangPath}.sort_order.integer"),
            'sort_order.min' => __("{$this->backendLangPath}.sort_order.min"),
            'sort_order.unique' => __("{$this->backendLangPath}.sort_order.unique"),

            'notes.string' => __("{$this->backendLangPath}.notes.string"),
            'notes.max' => __("{$this->backendLangPath}.notes.max", ['max' => (int) getRequiredSettingValue('max_product_shop_notes_length', app()->getLocale())]),

            'translations.required' => __("{$this->backendLangPath}.translations.required"),
            'translations.array' => __("{$this->backendLangPath}.translations.array"),

            'translations.*.lang_id.required' => __("{$this->backendLangPath}.translations.lang_id.required"),
            'translations.*.lang_id.exists' => __("{$this->backendLangPath}.translations.lang_id.exists"),

            'translations.*.name.required' => __("{$this->backendLangPath}.translations.name.required"),
            'translations.*.name.string' => __("{$this->backendLangPath}.translations.name.string"),
            'translations.*.name.max' => __("{$this->backendLangPath}.translations.name.max"),
            'translations.*.name.unique' => __("{$this->backendLangPath}.translations.name.unique_in_shop"),

            'translations.*.description.required' => __("{$this->backendLangPath}.translations.description.required"),
            'translations.*.description.string' => __("{$this->backendLangPath}.translations.description.string"),
        ];
    }
}