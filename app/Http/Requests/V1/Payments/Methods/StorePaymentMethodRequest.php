<?php

namespace App\Http\Requests\V1\Payments\Methods;

use App\Enums\Payments\Methods\PaymentMethodDriver;
use App\Enums\Payments\Methods\PaymentMethodMode;
use App\Enums\Payments\Methods\PaymentMethodStatus;
use App\Enums\Payments\Methods\PaymentMethodType;
use App\Models\PaymentMethodTranslation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la création d'une méthode de paiement.
 *
 * Valide les données entrantes pour la création d'une méthode (payment_methods)
 * avec ses traductions associées (payment_method_translations).
 */
class StorePaymentMethodRequest extends FormRequest
{
    /**
     * Chemin de base pour les traductions des messages de validation.
     */
    protected string $backendLangPath = 'v1/backend/views/pages/payments/methods/messages/payment-methods-messages-validation.payment-methods';

    /**
     * Détermine si l'utilisateur est autorisé à faire cette requête.
     * L'autorisation est gérée par le middleware de permissions.
     */
    public function authorize(): bool
    {
        return true; // ← géré par middleware
    }

    /**
     * Règles de validation.
     *
     * NOTE : les règles d'unicité "par langue" sont construites dynamiquement
     * en PHP (voir plus bas), car Laravel n'interprète PAS "{translations.*.lang_id}"
     * comme une référence dynamique (il le traite comme une chaîne littérale).
     */
    public function rules(): array
    {
        $rules = [
            // ── Champs de la table payment_methods ──
            // code : minuscules, chiffres et tirets (ex: 'cash', 'fedapay', 'kkiapay')
            'code' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('payment_methods', 'code')],

            'type' => ['required', Rule::in(PaymentMethodType::values())],

            // driver : requis uniquement pour un paiement en ligne, ignoré sinon
            'driver' => ['nullable', 'required_if:type,online', Rule::in(PaymentMethodDriver::values())],

            'mode' => ['required', Rule::in(PaymentMethodMode::values())],

            // clé publique uniquement (jamais de secret) — requise pour un paiement en ligne
            'key_public' => ['nullable', 'string', 'max:255', 'required_if:type,online'],

            // configuration JSON libre (options non sensibles)
            'others' => ['nullable', 'string'],

            'status' => ['required', Rule::in(PaymentMethodStatus::values())],

            // ── Traductions ──
            'translations' => ['required', 'array'],
            'translations.*.lang_id' => ['required', 'exists:langs,id'],
            'translations.*.description' => ['required', 'string', 'max:1000'],
        ];

        // ────────────────────────────────────────────────────────────
        // Règle "unique par langue" sur le nom, basée sur le lang_id réel
        // de chaque ligne de traduction (l'index DB inclut les soft-deleted).
        // ────────────────────────────────────────────────────────────
        $translations = $this->input('translations', []);

        foreach ($translations as $index => $translation) {
            $langId = $translation['lang_id'] ?? null;

            $rules["translations.{$index}.name"] = [
                'required',
                'string',
                'max:150',
                Rule::unique('payment_method_translations', 'name')
                    ->where(fn ($query) => $query->where('lang_id', $langId)),
            ];
        }

        return $rules;
    }

    /**
     * Hook personnalisé après validation.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {

            // 1. others : JSON valide + aucun secret
            $this->validateOthers($validator);

            // 2. Traductions : doublons de langue + unicité du nom par langue
            $translations = $this->input('translations', []);

            // On récupère tous les lang_id des traductions soumises
            $langIds = collect($translations)->pluck('lang_id');

            // Si un même lang_id apparaît plusieurs fois, on ajoute une erreur de validation
            if ($langIds->count() !== $langIds->unique()->count()) {
                $validator->errors()->add('translations', __("{$this->backendLangPath}.translations.lang_id.duplicate"));
            }

            // On vérifie l'unicité du nom par langue, en tenant compte des traductions existantes dans la base
            $seen = [];

            // On parcourt chaque traduction soumise pour vérifier les doublons de nom par langue
            foreach ($translations as $key => $translation) {

                // Si la traduction n'est pas un tableau, on ignore cette entrée
                if (! is_array($translation)) {
                    continue;
                }

                // On récupère le lang_id et le nom de la traduction
                $langId = $translation['lang_id'] ?? null;

                if (! $langId) {
                    continue;
                }

                // On récupère le nom de la traduction, ou null si absent
                $name = $translation['name'] ?? null;

                if ($name === null || $name === '') {
                    continue;
                }

                // On crée une empreinte unique pour la combinaison lang_id + nom
                $fingerprint = serialize([(string) $langId, (string) $name]);

                // Si cette combinaison a déjà été vue dans les traductions soumises, on ajoute une erreur de validation
                if (isset($seen[$fingerprint])) {
                    $validator->errors()->add("translations.{$key}.name", __('validation.unique', ['attribute' => 'name']));

                    continue;
                }

                // On marque cette combinaison comme vue pour les prochaines itérations
                $seen[$fingerprint] = true;

                // On vérifie si le nom existe déjà dans la base pour ce lang_id
                $exists = PaymentMethodTranslation::where('lang_id', $langId)
                    ->where('name', $name)
                    ->exists();

                // Si le nom existe déjà dans la base pour ce lang_id, on ajoute une erreur de validation
                if ($exists) {
                    $validator->errors()->add("translations.{$key}.name", __("{$this->backendLangPath}.translations.name.unique"));
                }
            }
        });
    }

    /**
     * Vérifie que le champ `others` est un JSON valide et ne contient aucun secret.
     */
    private function validateOthers($validator): void
    {
        $others = $this->input('others');

        if ($others === null || $others === '') {
            return;
        }

        // Si c'est une chaîne, on tente de la décoder en JSON
        if (is_string($others)) {

            // On décode une première fois pour vérifier la validité du JSON
            json_decode($others, true);

            // Si le JSON est invalide, on ajoute une erreur de validation
            if (json_last_error() !== JSON_ERROR_NONE) {
                $validator->errors()->add('others', __("{$this->backendLangPath}.others.invalid_json"));

                return;
            }

            // On décode à nouveau pour obtenir un tableau associatif
            $others = json_decode($others, true);
        }

        // Si ce n'est pas un tableau après décodage, on ajoute une erreur de validation
        if (! is_array($others)) {
            $validator->errors()->add('others', __("{$this->backendLangPath}.others.invalid_json"));

            return;
        }

        // Interdit tout secret dans `others` (les secrets restent dans .env / config).
        $forbidden = ['secret', 'password', 'passwd', 'private', 'token', 'apikey', 'api_key', 'apisecret', 'api_secret', 'client_secret', 'webhook_secret'];
        $found = [];

        // On parcourt les clés du tableau `others` pour détecter toute occurrence d'un mot interdit
        foreach (array_keys($others) as $key) {

            // On normalise la clé en minuscules pour la comparaison
            $normalized = strtolower((string) $key);

            // On vérifie si la clé contient un mot interdit
            foreach ($forbidden as $needle) {

                // Si la clé contient un mot interdit, on l'ajoute à la liste des clés trouvées
                if (str_contains($normalized, $needle)) {
                    $found[] = $key;

                    break;
                }

            }
        }

        // Si des clés interdites ont été trouvées, on ajoute une erreur de validation avec la liste des clés concernées
        if (! empty($found)) {
            $validator->errors()->add('others', __("{$this->backendLangPath}.others.secret_forbidden", ['keys' => implode(', ', $found)]));
        }
    }

    /**
     * Messages de validation personnalisés.
     */
    public function messages(): array
    {
        return [
            // code
            'code.required' => __("{$this->backendLangPath}.code.required"),
            'code.string' => __("{$this->backendLangPath}.code.string"),
            'code.max' => __("{$this->backendLangPath}.code.max"),
            'code.regex' => __("{$this->backendLangPath}.code.regex"),
            'code.unique' => __("{$this->backendLangPath}.code.unique"),

            // type
            'type.required' => __("{$this->backendLangPath}.type.required"),
            'type.in' => __("{$this->backendLangPath}.type.in"),

            // driver
            'driver.required_if' => __("{$this->backendLangPath}.driver.required_if"),
            'driver.in' => __("{$this->backendLangPath}.driver.in"),

            // mode
            'mode.required' => __("{$this->backendLangPath}.mode.required"),
            'mode.in' => __("{$this->backendLangPath}.mode.in"),

            // key_public
            'key_public.required_if' => __("{$this->backendLangPath}.key_public.required_if"),
            'key_public.string' => __("{$this->backendLangPath}.key_public.string"),
            'key_public.max' => __("{$this->backendLangPath}.key_public.max"),

            // others
            'others.string' => __("{$this->backendLangPath}.others.invalid_json"),

            // status
            'status.required' => __("{$this->backendLangPath}.status.required"),
            'status.in' => __("{$this->backendLangPath}.status.in"),

            // translations
            'translations.required' => __("{$this->backendLangPath}.translations.required"),
            'translations.array' => __("{$this->backendLangPath}.translations.array"),

            'translations.*.lang_id.required' => __("{$this->backendLangPath}.translations.lang_id.required"),
            'translations.*.lang_id.exists' => __("{$this->backendLangPath}.translations.lang_id.exists"),

            'translations.*.name.required' => __("{$this->backendLangPath}.translations.name.required"),
            'translations.*.name.string' => __("{$this->backendLangPath}.translations.name.string"),
            'translations.*.name.max' => __("{$this->backendLangPath}.translations.name.max"),
            'translations.*.name.unique' => __("{$this->backendLangPath}.translations.name.unique"),

            'translations.*.description.required' => __("{$this->backendLangPath}.translations.description.required"),
            'translations.*.description.string' => __("{$this->backendLangPath}.translations.description.string"),
            'translations.*.description.max' => __("{$this->backendLangPath}.translations.description.max"),
        ];
    }
}