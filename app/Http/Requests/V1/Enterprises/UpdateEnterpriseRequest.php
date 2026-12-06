<?php

namespace App\Http\Requests\V1\Enterprises;

use App\Enums\Enterprises\EnterpriseStatus;
use App\Models\Enterprise;
use App\Traits\LogActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function __;

/**
 * Requête de validation pour la mise à jour d'une entreprise.
 *
 * Gère l'unicité du code (en excluant l'entreprise courante).
 */
class UpdateEnterpriseRequest extends FormRequest
{
    use LogActivity;

    /**
     * Chemin de base pour les traductions des messages de validation.
     */
    protected string $backendLangPath = 'v1/backend/views/pages/enterprises/messages/enterprises-messages-validation.enterprises';

    // ID de l'entreprise résolu une seule fois par requête
    protected ?int $enterpriseId = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Résout et met en cache l'ID de l'entreprise à partir du binding implicite de route.
     */
    protected function getEnterpriseId(): ?int
    {
        if ($this->enterpriseId === null) {
            $this->enterpriseId = $this->route('enterprise')?->getKey();
        }

        return $this->enterpriseId;
    }

    public function rules(): array
    {
        $enterpriseId = $this->getEnterpriseId();

        if (! $enterpriseId) {

            $this->logActivity(type: 'error', action: 'backend.enterprises.update', context: ['enterprise_uuid' => $this->route('enterprise')?->uuid], message: 'Enterprise not found for update.', activity: __("{$this->backendLangPath}.not_found"), is_success: false);

            abort(404, __("{$this->backendLangPath}.not_found"));
        }

        $rules = [
            // ── Champs de enterprises ──
            'division_id' => ['required', 'integer', 'exists:geo_divisions,id'],

            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[a-z0-9][a-z0-9-]*$/',
                Rule::notIn(StoreEnterpriseRequest::RESERVED_CODES),
                Rule::unique('enterprises', 'code')->ignore($enterpriseId),
            ],

            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{6,30}$/'],
            'website' => ['nullable', 'url', 'max:255'],

            'status' => ['required', Rule::in(EnterpriseStatus::values())],

            // ── Traductions ──
            'translations' => ['required', 'array'],
            'translations.*.lang_id' => ['required', 'exists:langs,id'],
            'translations.*.name' => ['required', 'string', 'max:150'],
            'translations.*.description' => ['required', 'string', 'max:1000'],
        ];

        return $rules;
    }

    // Cette fonction est utilisée pour ajouter des règles de validation 
    // supplémentaires après que les règles de base ont été appliquées. 
    // Elle est particulièrement utile pour vérifier des conditions complexes ou des relations entre 
    // les champs qui ne peuvent pas être facilement exprimées dans les règles de validation standard.
    // Cette fonction vérifie notamment les doublons de lang_id dans le payload des traductions.
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {

            $translations = $this->input('translations', []);

            $langIds = collect($translations)->pluck('lang_id');

            if ($langIds->count() !== $langIds->unique()->count()) {
                $validator->errors()->add('translations', __("{$this->backendLangPath}.translations.lang_id.duplicate"));
            }
        });
    }

    public function messages(): array
    {
        return [
            // division_id
            'division_id.required' => __("{$this->backendLangPath}.division_id.required"),
            'division_id.integer' => __("{$this->backendLangPath}.division_id.integer"),
            'division_id.exists' => __("{$this->backendLangPath}.division_id.exists"),

            // code
            'code.required' => __("{$this->backendLangPath}.code.required"),
            'code.string' => __("{$this->backendLangPath}.code.string"),
            'code.max' => __("{$this->backendLangPath}.code.max"),
            'code.regex' => __("{$this->backendLangPath}.code.regex"),
            'code.not_in' => __("{$this->backendLangPath}.code.reserved"),
            'code.unique' => __("{$this->backendLangPath}.code.unique"),

            // email
            'email.required' => __("{$this->backendLangPath}.email.required"),
            'email.email' => __("{$this->backendLangPath}.email.email"),
            'email.max' => __("{$this->backendLangPath}.email.max"),

            // phone
            'phone.required' => __("{$this->backendLangPath}.phone.required"),
            'phone.string' => __("{$this->backendLangPath}.phone.string"),
            'phone.max' => __("{$this->backendLangPath}.phone.max"),
            'phone.regex' => __("{$this->backendLangPath}.phone.regex"),

            // website
            'website.url' => __("{$this->backendLangPath}.website.url"),
            'website.max' => __("{$this->backendLangPath}.website.max"),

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
            'translations.*.description.required' => __("{$this->backendLangPath}.translations.description.required"),
            'translations.*.description.string' => __("{$this->backendLangPath}.translations.description.string"),
            'translations.*.description.max' => __("{$this->backendLangPath}.translations.description.max"),
        ];
    }
}