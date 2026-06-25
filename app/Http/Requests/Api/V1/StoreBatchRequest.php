<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'batch_number' => ['required', 'string', 'max:100', 'unique:batches,batch_number'],
            'production_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:production_date'],
            'initial_qty' => ['required', 'integer', 'min:0'],
            'available_qty' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
