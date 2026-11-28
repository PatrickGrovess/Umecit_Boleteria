<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isAdmin() ?? false; }
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:180'], 'slug' => ['nullable', 'string', 'max:200', Rule::unique('events', 'slug')->ignore($this->route('event'))],
            'description' => ['nullable', 'string'], 'category' => ['required', Rule::in(['sports', 'academic', 'cultural', 'other'])], 'location' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'booking_closes_at' => ['nullable', 'date', 'before_or_equal:starts_at'],
            'capacity' => ['required', 'integer', 'min:1'], 'ticket_price' => ['nullable', 'numeric', 'min:0'], 'status' => ['nullable', Rule::in(['draft', 'published', 'cancelled', 'completed'])],
            'ticket_types' => ['sometimes', 'array', 'min:1'], 'ticket_types.*.name' => ['required_with:ticket_types', 'string', 'max:100'],
            'ticket_types.*.description' => ['nullable', 'string'], 'ticket_types.*.price' => ['required_with:ticket_types', 'numeric', 'min:0'],
            'ticket_types.*.capacity' => ['required_with:ticket_types', 'integer', 'min:1'], 'ticket_types.*.is_active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120']];
    }
}
