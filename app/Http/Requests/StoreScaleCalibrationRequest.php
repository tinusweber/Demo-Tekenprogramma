<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreScaleCalibrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_x' => ['required', 'numeric', 'min:0'],
            'start_y' => ['required', 'numeric', 'min:0'],
            'end_x' => ['required', 'numeric', 'min:0'],
            'end_y' => ['required', 'numeric', 'min:0'],
            'real_distance_cm' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ];
    }
}
