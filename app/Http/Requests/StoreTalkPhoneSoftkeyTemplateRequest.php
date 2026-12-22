<?php

namespace App\Http\Requests;

use App\Support\Localization\ValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreTalkPhoneSoftkeyTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check() && userCheckPermission('talkphone_softkey_template_create');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'enabled' => ['required', Rule::in(['true', 'false'])],
            'keys' => ['nullable', 'array', 'max:32'],
            'keys.*.key_index' => ['nullable', 'integer', 'min:1'],
            'keys.*.key_type' => ['nullable', 'string', 'max:50'],
            'keys.*.key_value' => ['nullable', 'string', 'max:80'],
            'keys.*.key_label' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function messages(): array
    {
        return ValidationMessages::common();
    }

    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'description' => __('Description'),
            'enabled' => __('Enabled'),
            'keys' => __('Keys'),
            'keys.*.key_index' => __('Key number'),
            'keys.*.key_type' => __('Key type'),
            'keys.*.key_value' => __('Key value'),
            'keys.*.key_label' => __('Key label'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('enabled')) {
            $this->merge(['enabled' => 'true']);
        }
    }
}
