<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'channel' => ['nullable', Rule::in(ChannelName::values())],
            'response_status' => ['nullable', 'string', 'max:32'],
            'synced_from' => ['nullable', 'date'],
            'synced_to' => ['nullable', 'date', 'after_or_equal:synced_from'],
            'sort' => ['nullable', Rule::in(['synced_at', '-synced_at', 'created_at', '-created_at', 'requested_stock', '-requested_stock'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
