<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isAdmin() ?? false; }
    public function rules(): array
    {
        $rules = ['name' => ['required', 'string', 'max:180'], 'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'description' => ['nullable', 'string'], 'category' => ['required', Rule::in(['clothing', 'accessory', 'other'])], 'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'], 'image' => ['nullable', 'image', 'max:5120'], 'variants' => ['required', 'array', 'min:1'],
            'variants.*.option_name' => ['required', 'string', 'max:60'],
            'variants.*.option_value' => ['required', 'string', 'max:80', 'distinct'], 'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'], 'variants.*.is_active' => ['sometimes', 'boolean']];
        foreach ($this->input('variants', []) as $index => $variant) {
            $uniqueSku = Rule::unique('product_variants', 'sku');
            if ($productId = $this->route('product')) {
                $existingId = DB::table('product_variants')->where('product_id', $productId)->where('sku', $variant['sku'] ?? '')->value('id');
                if ($existingId) $uniqueSku->ignore($existingId);
            }
            $rules['variants.'.$index.'.sku'] = ['required', 'string', 'max:100', 'distinct', $uniqueSku];
        }
        return $rules;
    }
}
