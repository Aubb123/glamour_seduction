<?php

namespace App\Http\Requests\V1\Payments\Methods;

use App\Enums\Payments\Methods\PaymentMethodDriver;
use App\Enums\Payments\Methods\PaymentMethodMode;
use App\Enums\Payments\Methods\PaymentMethodStatus;
use App\Enums\Payments\Methods\PaymentMethodType;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use App\Traits\LogActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la mise à jour d'une méthode de paiement.
 *
 * Gère l'unicité du code et du nom par langue en excluant la méthode courante.
 */
class UpdatePaymentMethodRequest extends FormRequest
{
    use LogActivity;

    /**
     * Chemin de base pour les traductions des messages de validation.
     */
    protected string $backendLangPath = 'v1/backend/views/pages/payments/methods/messages/payment-methods-messages-validation.payment-methods';

    // ID de la méthode résolu une seule fois par requête
    protected ?int $paymentMethodId = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Résout et met en cache l'ID de la méthode à partir du binding implicite de route.
     *
     * NB : le paramètre de route est `{paymentMethod}` (lié par UUID), PAS `{uuid}`.
     */
    protected function getPaymentMethodId(): ?int
    {
        if ($this->paymentMethodId === null) {
            $this->paymentMethodId = $this->route('paymentMethod')?->getKey();
        }

        return $this->paymentMethodId;
    }

    public function rules(): array
    {
        $paymentMethodId = $this->getPaymentMethodId();

        if (! $paymentMethodId) {

            $this->logActivity(type: 'error', action: 'backend.payment-methods.update', context: ['payment_method_uuid' => $this->route('paymentMethod')?->uuid], message: 'PaymentMethod not found for update.', activity: __("{$this->backendLangPath}.not_found"), is_success: false);

            abort(404, __("{$this->backendLangPath}.not_found"));
        }

        $rules = [
            // ── Champs de la table payment_methods ──
            'code' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('payment_methods', 'code')->ignore($paymentMethodId)],

            'type' => ['required', Rule::in(PaymentMethodType::values())],

            'driver' => ['nullable', 'required_if:type,online', Rule::in(PaymentMethodDriver::values())],

            'mode' => ['required', Rule::in(PaymentMethodMode::values())],

            'key_public' => ['nullable', 'string', 'max:255', 'required_if:type,online'],

            'others' => ['nullable', 'string'],

            'status' => ['required', Rule::in(PaymentMethodStatus::values())],

            // ── Traductions ──
            'translations' => ['required', 'array'],
            'translations.*.lang_id' => ['required', 'exists:langs,id'],
            'translations.*.description' => ['required', 'string', 'max:1000'],
        ];

        // ────────────────────────────────────────────────────────────
        // Règle "unique par langue" sur le nom, en excluant la méthode courante.
        // ────────────────────────────────────────────────────────────
        $translations = $this->input('translations', []);

        foreach ($translations as $index => $translation) {
            $langId = $translation['lang_id'] ?? null;

            $rules["translations.{$index}.name"] = ['required','string','max:150',
                Rule::unique('payment_method_translations', 'name')->where(fn ($query) => $query->where('lang_id', $langId))->ignore($paymentMethodId, 'payment_method_id'),
            ];
        }

        return $rules;
    }

    // On utilise la méthode withValidator pour ajouter des validations personnalisées après les règles de base.
    public function withValidator($validator): void
    {
        $paymentMethodId = $this->getPaymentMethodId();

        if (! $paymentMethodId) {
            return;
        }

        // On ajoute une fonction de rappel pour effectuer des validations supplémentaires après les règles de base.
        $validator->after(function ($validator) use ($paymentMethodId): void {

            // 1. others : JSON valide + aucun secret
            $this->validateOthers($validator);

            // 2. Traductions : doublons de langue + unicité du nom par langue
            $translations = $this->input('translations', []);

            // On vérifie les doublons de lang_id dans les traductions soumises
            $langIds = collect($translations)->pluck('lang_id');

            // Si le nombre de lang_id soumis est différent du nombre de lang_id uniques, il y a des doublons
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
                $exists = PaymentMethodTranslation::where('lang_id', $langId)->where('name', $name)->where('payment_method_id', '!=', $paymentMethodId)->exists();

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
        // On récupère la valeur du champ `others` depuis la requête
        $others = $this->input('others');

        if ($others === null || $others === '') {
            return;
        }

        // Si `others` est une chaîne de caractères, on tente de la décoder en JSON
        if (is_string($others)) {

            // On tente de décoder le JSON pour vérifier sa validité
            json_decode($others, true);

            // Si la décodification échoue, on ajoute une erreur de validation
            if (json_last_error() !== JSON_ERROR_NONE) {

                // On ajoute une erreur de validation pour le champ `others` avec un message d'erreur approprié
                $validator->errors()->add('others', __("{$this->backendLangPath}.others.invalid_json"));

                return;
            }

            // Si le JSON est valide, on le convertit en tableau pour les vérifications suivantes
            $others = json_decode($others, true);
        }

        // Si `others` n'est pas un tableau après la décodification, on ajoute une erreur de validation
        if (! is_array($others)) {
            $validator->errors()->add('others', __("{$this->backendLangPath}.others.invalid_json"));

            return;
        }

        // On définit une liste de clés interdites pour éviter de stocker des secrets dans `others`
        $forbidden = ['secret', 'password', 'passwd', 'private', 'token', 'apikey', 'api_key', 'apisecret', 'api_secret', 'client_secret', 'webhook_secret'];
        $found = [];

        // On parcourt les clés du tableau `others` pour vérifier si elles contiennent des mots interdits
        foreach (array_keys($others) as $key) {

            // On normalise la clé pour une comparaison insensible à la casse
            $normalized = strtolower((string) $key);

            // On vérifie si la clé contient l'un des mots interdits
            foreach ($forbidden as $needle) {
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