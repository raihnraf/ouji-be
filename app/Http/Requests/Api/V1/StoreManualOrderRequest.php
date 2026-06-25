<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::in(ChannelName::values())],
            'external_event_id' => ['nullable', 'string', 'max:150'],
            'external_order_id' => ['required', 'string', 'max:150'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'ordered_at' => ['required', 'date'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string', 'max:100'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
