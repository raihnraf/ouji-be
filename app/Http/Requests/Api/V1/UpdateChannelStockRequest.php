<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChannelStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel_name' => [
                'sometimes',
                Rule::in(ChannelName::values()),
                Rule::unique('channel_stocks', 'channel_name')
                    ->where(fn ($query) => $query->where('product_id', $this->route('product')->id))
                    ->ignore($this->route('channelStock')),
            ],
            'channel_product_id' => ['sometimes', 'string', 'max:100'],
        ];
    }
}
