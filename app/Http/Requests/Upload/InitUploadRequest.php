<?php

namespace App\Http\Requests\Upload;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InitUploadRequest extends FormRequest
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
            'file_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9_\-. ]+$/',
            ],
            'file_size' => [
                'required',
                'integer',
                'min:1',
                'max:104857600',
            ],
            'mime_type' => [
                'required',
                'string',
                'in:image/jpeg,image/png,image/webp',
            ],
            'checksum' => [
                'required',
                'string',
                'size:64',
                'regex:/^[a-f0-9]{64}$/i',
            ],
            'total_chunks' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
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
            'file_name.required' => 'File name is required.',
            'file_name.regex' => 'Invalid file name.',
            'file_size.max' => 'Maximum upload size is 100MB.',
            'mime_type.in' => 'Only JPG, PNG and WEBP are allowed.',
            'checksum.size' => 'Invalid checksum format.',
            'checksum.regex' => 'Checksum must be SHA-256.',
            'total_chunks.max' => 'Chunk count too large.'
        ];
    }
}