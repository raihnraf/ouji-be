<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LowStockReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'threshold' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', 'in:shortage_qty,-shortage_qty,name,-name,available_stock,-available_stock'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
