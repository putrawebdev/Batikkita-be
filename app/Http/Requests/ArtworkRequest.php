<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ArtworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kepemilikan dicek di controller
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'max:100'],
            'template_id' => ['nullable', 'integer', Rule::exists('coloring_templates', 'id')->where('status', 'published')],
            'coloring_data' => ['nullable', 'array', 'max:500'],
            'coloring_data.*' => ['string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'image' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'coloring_data.*.regex' => 'Warna harus berformat hex, contoh #A66A3F.',
        ];
    }

    /** Kunci coloring_data harus berupa ID region (region-1, region-2, ...). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach (array_keys((array) $this->input('coloring_data', [])) as $key) {
                    if (! preg_match('/^region-\d+$/', (string) $key)) {
                        $validator->errors()->add('coloring_data', 'ID region tidak valid.');
                        break;
                    }
                }
            },
        ];
    }
}
