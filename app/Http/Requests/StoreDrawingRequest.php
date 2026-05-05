<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDrawingRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:4000'],
            'drawing' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:20480'],
        ];
    }

    public function messages(): array
    {
        return [
            'drawing.required' => 'Upload eerst een bouwtekening.',
            'drawing.image' => 'Het bestand moet een geldige afbeelding zijn.',
            'drawing.mimes' => 'Ondersteunde bestanden zijn PNG, JPG en JPEG.',
            'drawing.max' => 'De tekening mag maximaal 20 MB zijn.',
        ];
    }
}
