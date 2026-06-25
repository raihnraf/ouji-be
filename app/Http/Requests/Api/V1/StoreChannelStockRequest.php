<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChannelStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel_name' => [
                'required',
                Rule::in(ChannelName::values()),
                Rule::unique('channel_stocks', 'channel_name')->where(
                    fn ($query) => $query->where('product_id', $this->route('product')->id),
                ),
            ],
            'channel_product_id' => ['required', 'string', 'max:100'],
        ];
    }
}
