<?php

namespace App\Http\Requests\Api\Import;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ImportProductsRequest extends FormRequest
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
            'file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:102400', // 100MB
            ],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' =>
                'CSV file is required.',
            'file.file' =>
                'Invalid upload file.',
            'file.mimes' =>
                'Only CSV files are allowed.',
            'file.max' =>
                'CSV file exceeds 100MB limit.',
        ];
    }
}
