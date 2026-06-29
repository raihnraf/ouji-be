<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'ordered_from' => $this->input('ordered_from', $this->input('date_from')),
            'ordered_to' => $this->input('ordered_to', $this->input('date_to')),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'channel' => ['nullable', Rule::in(ChannelName::values())],
            'status' => ['nullable', 'string', 'max:50'],
            'ordered_from' => ['nullable', 'date'],
            'ordered_to' => ['nullable', 'date', 'after_or_equal:ordered_from'],
            'sort' => ['nullable', Rule::in(['ordered_at', '-ordered_at', 'created_at', '-created_at', 'total_amount', '-total_amount'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
