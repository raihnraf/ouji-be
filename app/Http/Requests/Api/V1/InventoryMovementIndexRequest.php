<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\InventoryMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryMovementIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'movement_type' => ['nullable', Rule::in(InventoryMovementType::values())],
            'reference_type' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', Rule::in(['created_at', '-created_at', 'qty', '-qty'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
