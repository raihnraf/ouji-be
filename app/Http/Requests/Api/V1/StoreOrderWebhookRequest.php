<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChannelName;
use App\Services\OrderIngestionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StoreOrderWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:100'],
            'external_event_id' => ['required', 'string', 'max:150'],
            'signature' => ['nullable', 'string', 'max:255'],
            'order.external_order_id' => ['required', 'string', 'max:150'],
            'order.customer_name' => ['nullable', 'string', 'max:255'],
            'order.ordered_at' => ['required', 'date'],
            'order.total_amount' => ['nullable', 'numeric', 'min:0'],
            'order.items' => ['required', 'array', 'min:1'],
            'order.items.*.sku' => ['required', 'string', 'max:100'],
            'order.items.*.qty' => ['required', 'integer', 'min:1'],
            'order.items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'channel' => ['sometimes', Rule::in(ChannelName::values())],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'channel' => $this->route('channel'),
        ]);
    }

    protected function failedValidation(Validator $validator): void
    {
        $channel = ChannelName::tryFrom((string) $this->route('channel'));

        if ($channel !== null) {
            try {
                app(OrderIngestionService::class)->recordRejected($channel, $this->all(), 'invalid_payload');
            } catch (\Throwable $exception) {
                Log::warning('Failed to persist invalid webhook payload.', [
                    'channel' => $channel->value,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        parent::failedValidation($validator);
    }
}
