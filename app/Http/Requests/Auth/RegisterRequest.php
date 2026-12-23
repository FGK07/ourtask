<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize input before validation so the Breeze lowercase email rule is user friendly.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::defaults()],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ];
    }

    /**
     * Get custom validation messages for the registration request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('ourtask.auth.register_name_required'),
            'name.max' => __('ourtask.auth.register_name_max'),
            'email.required' => __('ourtask.auth.register_email_required'),
            'email.email' => __('ourtask.auth.register_email_invalid'),
            'email.lowercase' => __('ourtask.auth.register_email_invalid'),
            'email.unique' => __('ourtask.auth.register_email_taken'),
            'email.max' => __('ourtask.auth.register_email_max'),
            'password.required' => __('ourtask.auth.register_password_required'),
            'password.min' => __('ourtask.auth.register_password_min'),
            'password_confirmation.required' => __('ourtask.auth.register_password_confirmation_required'),
            'password_confirmation.same' => __('ourtask.auth.register_password_mismatch'),
        ];
    }
}
