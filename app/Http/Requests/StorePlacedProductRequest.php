<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePlacedProductRequest extends FormRequest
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
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'label' => ['nullable', 'string', 'max:160'],
            'x' => ['required', 'numeric'],
            'y' => ['required', 'numeric'],
            'width_cm' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'height_cm' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'rotation_degrees' => ['nullable', 'numeric', 'min:-3600', 'max:3600'],
            'note' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
