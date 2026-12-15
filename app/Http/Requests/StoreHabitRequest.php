<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\HabitFrequencyType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHabitRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'frequency_type' => ['required', Rule::enum(HabitFrequencyType::class)],
            'weekdays' => ['required_if:frequency_type,weekdays', 'nullable', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,7'],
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
            'name.required' => __('ourtask.validation.habit_name_required'),
            'name.max' => __('ourtask.validation.habit_name_max'),
            'frequency_type.required' => __('ourtask.validation.habit_frequency_required'),
            'frequency_type.enum' => __('ourtask.validation.habit_frequency_invalid'),
            'weekdays.required_if' => __('ourtask.validation.habit_weekdays_required'),
            'weekdays.min' => __('ourtask.validation.habit_weekdays_required'),
            'weekdays.*.between' => __('ourtask.validation.habit_weekdays_invalid'),
        ];
    }
}
