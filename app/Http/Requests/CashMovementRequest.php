<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CashMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:withdrawal,supply'],
            'amount' => ['required', 'string', 'max:24'],
            'reason' => ['required', 'string', 'max:200'],
            'destination_or_origin' => ['nullable', 'string', 'max:120'],
        ];
    }
}
