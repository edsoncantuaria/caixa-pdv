<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenCashRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'opening_float' => ['required', 'string', 'max:24'],
            'notes' => ['nullable', 'string', 'max:240'],
        ];
    }
}
