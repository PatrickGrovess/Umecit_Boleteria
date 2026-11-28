<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array
    {
        return ['idempotency_key' => ['required', 'uuid'], 'tickets' => ['sometimes', 'array'], 'tickets.*.ticket_type_id' => ['required', 'integer', 'distinct', 'exists:ticket_types,id'], 'tickets.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'products' => ['sometimes', 'array'], 'products.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'], 'products.*.quantity' => ['required', 'integer', 'min:1', 'max:50']];
    }
}
