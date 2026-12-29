<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['product', 'custom_order', 'contact'])],
            'customer_name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:160'],
            'product_slug' => ['nullable', 'string', 'max:180'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'product_type' => ['nullable', 'string', 'max:160'],
            'preferred_size' => ['nullable', 'string', 'max:120'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'subject' => ['nullable', 'string', 'max:180'],
            'customisation_notes' => ['nullable', 'string', 'max:2000'],
            'message' => ['nullable', 'string', 'max:2000'],
            // Honeypot field — bots fill this, real users never see it
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
