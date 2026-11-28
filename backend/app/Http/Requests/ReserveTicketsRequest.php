<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReserveTicketsRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array { return ['idempotency_key' => ['required', 'uuid'], 'items' => ['required', 'array', 'min:1'], 'items.*.ticket_type_id' => ['required', 'integer', 'distinct', 'exists:ticket_types,id'], 'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10']]; }
}
