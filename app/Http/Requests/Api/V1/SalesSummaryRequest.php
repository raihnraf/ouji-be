<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'channel' => ['nullable', Rule::in(ChannelName::values())],
            'sort' => ['nullable', Rule::in(['revenue', '-revenue', 'units_sold', '-units_sold', 'orders_count', '-orders_count', 'name', '-name'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
