<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewNfeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-catalog') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'xml_file' => ['nullable', 'file', 'max:1024'],
            'xml_text' => ['nullable', 'string', 'max:1048576'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'xml_file.file' => 'Envie um arquivo XML válido.',
            'xml_file.max' => 'O arquivo XML deve ter no máximo 1 MB.',
            'xml_text.max' => 'O XML colado é grande demais (limite de 1 MB).',
        ];
    }
}
