<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UserLocale;
use App\Enums\UserTheme;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', Rule::enum(UserLocale::class)],
            'theme' => ['required', Rule::enum(UserTheme::class)],
            'timezone' => ['required', 'string', 'timezone:all'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'locale.required' => __('ourtask.validation.locale_required'),
            'locale.enum' => __('ourtask.validation.locale_invalid'),
            'theme.required' => __('ourtask.validation.theme_required'),
            'theme.enum' => __('ourtask.validation.theme_invalid'),
            'timezone.required' => __('ourtask.validation.timezone_required'),
            'timezone.timezone' => __('ourtask.validation.timezone_invalid'),
        ];
    }
}
