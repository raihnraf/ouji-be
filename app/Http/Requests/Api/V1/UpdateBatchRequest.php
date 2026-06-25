<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'batch_number' => ['sometimes', 'string', 'max:100', Rule::unique('batches', 'batch_number')->ignore($this->route('batch'))],
            'production_date' => ['sometimes', 'date'],
            'expiry_date' => ['sometimes', 'date'],
            'initial_qty' => ['sometimes', 'integer', 'min:0'],
            'available_qty' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
