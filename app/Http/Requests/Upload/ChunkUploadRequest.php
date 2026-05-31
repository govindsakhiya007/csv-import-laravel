<?php

namespace App\Http\Requests\Upload;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChunkUploadRequest extends FormRequest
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
            'upload_uuid' => [
                'required',
                'uuid',
                'exists:uploads,upload_uuid'
            ],
            'chunk_index' => [
                'required',
                'integer',
                'min:0'
            ],
            'total_chunks' => [
                'required',
                'integer',
                'min:1'
            ],
            'checksum' => [
                'required',
                'string',
                'size:64',
                'regex:/^[a-f0-9]{64}$/i'
            ],
            'chunk' => [
                'required',
                'file',
                'max:10240'
            ],
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'upload_uuid.exists' => 'Upload session not found.',
            'chunk.required' => 'Chunk file is required.',
            'chunk.max' => 'Chunk size exceeds limit.',
            'checksum.regex' => 'Invalid chunk checksum.',
        ];
    }

    /**
     * Additional validation.
     */
    public function withValidator(
        $validator
    ): void {
        $validator->after(
            function ($validator) {
                $chunkIndex =
                    (int)
                    $this->chunk_index;

                $totalChunks =
                    (int)
                    $this->total_chunks;

                if (
                    $chunkIndex >=
                    $totalChunks
                ) {
                    $validator
                        ->errors()
                        ->add(
                            'chunk_index',
                            'Invalid chunk index.'
                        );
                }
            }
        );
    }
}
