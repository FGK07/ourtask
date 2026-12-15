<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\HabitLogStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckInHabitRequest extends FormRequest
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
            'scheduled_local_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::enum(HabitLogStatus::class)],
        ];
    }
}
