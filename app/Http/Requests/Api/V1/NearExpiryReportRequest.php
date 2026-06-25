<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class NearExpiryReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'sort' => ['nullable', 'in:expiry_date,-expiry_date,available_qty,-available_qty,name,-name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
