<?php

namespace App\Http\Requests\V1\Products\ShopLocations;

use App\Enums\Products\ShopLocations\ProductShopLocationStatus;
use App\Enums\Products\ShopLocations\ProductShopLocationType;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
use App\Traits\LogActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

class UpdateProductShopLocationRequest extends FormRequest
{
    use LogActivity;

    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-validation.shopLocations';

    public function authorize(): bool
    {
        return true;
    }

    // Récupère l'ID de l'emplacement de boutique à partir de la route, 
    // ou renvoie une erreur 404 si l'emplacement n'existe pas.
    protected function getLocationId(): ?int
    {
        $location = $this->route('productShopLocation');

        if (! $location) {

            // Log de l'erreur : emplacement introuvable pour la mise à jour
            $this->logActivity(type: 'error', action: 'backend.product-shop-locations.update', context: ['location_uuid' => $this->route('productShopLocation')?->uuid], message: 'ProductShopLocation not found for update.', activity: __("{$this->backendLangPath}.not_found"), is_success: false);

            abort(404, __("{$this->backendLangPath}.not_found"));
        }

        return $location->id;
    }

    public function rules(): array
    {
        $locationId = $this->getLocationId();
        $shopId = (int) $this->route('productShopLocation')?->shop_id;

        return [
            'parent_id' => ['nullable', 'integer', 'exists:product_shop_locations,id'],
            'type' => ['required', Rule::in(ProductShopLocationType::values())],
            'status' => ['required', Rule::in(ProductShopLocationStatus::values())],
            'sort_order' => ['required', 'integer', 'min:0', Rule::unique('product_shop_locations', 'sort_order')->where(fn ($query) => $query->where('shop_id', $shopId))->ignore($locationId)],
            'notes' => ['nullable', 'string', 'max:'.(int) getRequiredSettingValue('max_product_shop_notes_length', app()->getLocale())],
            'translations' => ['required', 'array'],
            'translations.*.lang_id' => ['required', 'exists:langs,id'],
            'translations.*.name' => ['required', 'string', 'max:150'],
            'translations.*.description' => ['required', 'string'],
        ];
    }

    // Ajoute des validations supplémentaires après les règles de base, notamment pour vérifier l'unicité des noms de traduction par boutique et par langue, ainsi que la validité du parent.
    public function withValidator($validator): void
    {
        $locationId = $this->getLocationId();
        $shopId = (int) $this->route('productShopLocation')?->shop_id;

        $validator->after(function ($validator) use ($locationId, $shopId): void {

            $translations = $this->input('translations', []);

            if (! is_array($translations)) {
                return;
            }

            $langIds = collect($translations)->pluck('lang_id')->filter();

            if ($langIds->count() !== $langIds->unique()->count()) {
                $validator->errors()->add('translations', __("{$this->backendLangPath}.translations.lang_id.duplicate"));
            }

            $this->validateParent($validator, $shopId, $locationId);
            $this->validateTranslationNames($validator, $translations, $shopId, $locationId);
        });
    }

    // Valide la relation parente de l'emplacement. Cette fonction vérifie que le parent existe, n'est pas supprimé, appartient à la même boutique et ne crée pas de cycle dans la hiérarchie.
    private function validateParent($validator, int $shopId, ?int $locationId): void
    {
        // Récupère l'ID du parent depuis la requête
        $parentId = $this->input('parent_id');

        if ($parentId === null || $parentId === '') {
            return;
        }

        // Récupère l'emplacement parent, même s'il est supprimé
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

        // Récupère la profondeur maximale autorisée pour les emplacements parents depuis les paramètres
        $maxDepth = (int) getRequiredSettingValue('max_product_warehouse_location_parent_depth', app()->getLocale());

        // Parcourt les ancêtres pour vérifier les cycles
        while ($ancestor !== null && $guard < $maxDepth) {
            if ((int) $ancestor->id === $locationId) {
                $validator->errors()->add('parent_id', __("{$this->backendLangPath}.parent_id.cycle"));

                return;
            }

            $ancestor = $ancestor->parent_id
                ? ProductShopLocation::withTrashed()->find($ancestor->parent_id)
                : null;

            $guard++;
        }
    }

    // Valide que les noms des traductions sont uniques par boutique et par langue, en ignorant la casse. Cette fonction vérifie également que les noms ne sont pas dupliqués dans la requête elle-même.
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
            'parent_id.integer' => __("{$this->backendLangPath}.parent_id.integer"),
            'parent_id.exists' => __("{$this->backendLangPath}.parent_id.exists"),

            'type.required' => __("{$this->backendLangPath}.type.required"),
            'type.in' => __("{$this->backendLangPath}.type.in"),

            'status.required' => __("{$this->backendLangPath}.status.required"),
            'status.in' => __("{$this->backendLangPath}.status.in"),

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